<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\FundraiserStatus;
use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\NotificationInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ItemDonationService
{
    private const KYC_REQUIRED_MESSAGE = 'Akun Anda harus terverifikasi KYC terlebih dahulu untuk memposting donasi barang.';

    public function __construct(
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationInterface $notificationRepo,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublic(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->itemDonationRepo->getPublicPaginated($filters, $perPage);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilterOptions(): array
    {
        $metadata = $this->itemDonationRepo->getFilterMetadata();

        return [
            'categories' => $metadata['categories'],
            'conditions' => collect(ItemCondition::cases())->map(fn (ItemCondition $condition): array => [
                'value' => $condition->value,
                'label' => $condition->label(),
                'available_items_count' => $metadata['condition_counts'][$condition->value] ?? 0,
            ])->values()->all(),
            'locations' => [
                'provinces' => $metadata['provinces'],
                'cities' => $metadata['cities'],
            ],
            'posted_within_options' => [
                ['value' => '24h', 'label' => '24 Jam Terakhir'],
                ['value' => '7d', 'label' => '7 Hari Terakhir'],
                ['value' => '30d', 'label' => '30 Hari Terakhir'],
            ],
            'sort_options' => [
                ['value' => 'latest', 'label' => 'Terbaru'],
                ['value' => 'oldest', 'label' => 'Terlama'],
                ['value' => 'nearest', 'label' => 'Terdekat'],
                ['value' => 'quantity_desc', 'label' => 'Jumlah Terbanyak'],
                ['value' => 'quantity_asc', 'label' => 'Jumlah Tersedikit'],
            ],
            'radius_options_km' => [5, 10, 25, 50, 100],
            'total_available_items' => $metadata['total_available_items'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getMine(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->itemDonationRepo->getByUserIdPaginated($userId, $filters, $perPage);
    }

    /**
     * @return array{item_donation: ItemDonation}
     */
    public function findDetail(int $id, ?User $viewer = null): array
    {
        $donation = $this->itemDonationRepo->findByIdWithRelations($id);

        if (! $donation) {
            throw new NotFoundHttpException(trans('item_donation.not_found'));
        }

        $isPubliclyVisible = in_array($donation->status, [
            ItemDonationStatus::Available,
            ItemDonationStatus::Unavailable,
        ], true);

        if (! $isPubliclyVisible) {
            $canViewNonPublic = $viewer !== null
                && ($viewer->id === $donation->user_id || $viewer->isAdmin());

            if (! $canViewNonPublic) {
                throw new NotFoundHttpException(trans('item_donation.not_found'));
            }
        }

        return ['item_donation' => $donation];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{item_donation: ItemDonation}
     */
    public function create(User $user, array $data): array
    {
        $this->ensureKycVerified($user);

        $isDraft = (bool) ($data['is_draft'] ?? false);
        $category = ! empty($data['item_category_id'])
            ? $this->findCategoryOrFail((int) $data['item_category_id'])
            : null;

        $normalizedData = $this->normalizeMarketplaceFields($data, null);

        if (! $isDraft) {
            $this->ensurePublishableFieldsPresent($normalizedData, $category);
            $this->validateCategoryRules($category, $normalizedData);
        }

        $imagePaths = $this->extractImagePaths($normalizedData);
        $targetStatus = $isDraft
            ? ItemDonationStatus::Draft->value
            : ItemDonationStatus::PendingModeration->value;

        $payload = $this->buildPayload($user->id, $category, $normalizedData, isCreate: true, targetStatus: $targetStatus);

        $donation = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->create($payload, $imagePaths ?? [])
        );

        return ['item_donation' => $donation];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{item_donation: ItemDonation}
     */
    public function update(int $id, User $user, array $data): array
    {
        $this->ensureKycVerified($user);
        $donation = $this->findOwnedDonation($id, $user->id);

        if (($data['is_draft'] ?? null) === true && $donation->status !== ItemDonationStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => [trans('item_donation.cannot_revert_to_draft')],
            ]);
        }

        $keepAsDraft = $donation->status === ItemDonationStatus::Draft
            && (($data['is_draft'] ?? null) !== false)
            && (($data['status'] ?? null) !== ItemDonationStatus::PendingModeration->value);

        $categoryId = array_key_exists('item_category_id', $data)
            ? $data['item_category_id']
            : $donation->item_category_id;

        $category = ! empty($categoryId)
            ? $this->findCategoryOrFail((int) $categoryId)
            : null;

        $normalizedData = $this->normalizeMarketplaceFields($data, $donation);

        if (! $keepAsDraft) {
            $merged = $this->mergeWithExistingForValidation($donation, $normalizedData);
            $this->ensurePublishableFieldsPresent($merged, $category);
            $this->validateCategoryRules($category, $merged);
        }

        $imagePaths = $this->extractImagePaths($normalizedData);
        $targetStatus = $keepAsDraft
            ? ItemDonationStatus::Draft->value
            : ItemDonationStatus::PendingModeration->value;

        $payload = $this->buildPayload($user->id, $category, $normalizedData, isCreate: false, targetStatus: $targetStatus);

        $updated = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->update($donation, $payload, $imagePaths)
        );

        return ['item_donation' => $updated];
    }

    /**
     * Publish a saved draft or resubmit a rejected item donation for admin moderation.
     *
     * @return array{item_donation: ItemDonation}
     */
    public function submit(int $id, User $user): array
    {
        $this->ensureKycVerified($user);
        $donation = $this->findOwnedDonation($id, $user->id);

        if (! in_array($donation->status, [ItemDonationStatus::Draft, ItemDonationStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => [trans('item_donation.invalid_status_transition')],
            ]);
        }

        $category = $donation->item_category_id !== null
            ? $this->findCategoryOrFail((int) $donation->item_category_id)
            : null;

        $merged = $this->mergeWithExistingForValidation($donation, []);
        $this->ensurePublishableFieldsPresent($merged, $category);
        $this->validateCategoryRules($category, $merged);

        $updated = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->update($donation, [
                'status' => ItemDonationStatus::PendingModeration->value,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ], null)
        );

        return ['item_donation' => $updated];
    }

    /**
     * @return array{item_donation: ItemDonation}
     */
    public function updateStatus(int $id, User $user, string $status): array
    {
        $donation = $this->findOwnedDonation($id, $user->id);

        if (! in_array($donation->status, [ItemDonationStatus::Available, ItemDonationStatus::Unavailable], true)) {
            throw ValidationException::withMessages([
                'status' => [trans('item_donation.status_toggle_requires_approved')],
            ]);
        }

        $updated = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->updateStatus($donation, $status)
        );

        return ['item_donation' => $updated];
    }

    /**
     * Moderate a pending item donation (approve -> available, reject -> rejected).
     *
     * @return array{item_donation: ItemDonation}
     */
    public function moderate(int $id, User $admin, string $status, ?string $rejectionReason = null): array
    {
        if (! in_array($status, [
            ItemDonationStatus::Available->value,
            ItemDonationStatus::Rejected->value,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => [trans('item_donation.status_invalid')],
            ]);
        }

        $isApproved = $status === ItemDonationStatus::Available->value;
        $trimmedReason = $rejectionReason !== null ? trim($rejectionReason) : null;

        if (! $isApproved && ($trimmedReason === null || $trimmedReason === '')) {
            throw ValidationException::withMessages([
                'rejection_reason' => [trans('item_donation.rejection_reason_required')],
            ]);
        }

        return $this->transactionManager->run(function () use ($id, $admin, $status, $isApproved, $trimmedReason): array {
            $donation = $this->itemDonationRepo->findByIdForUpdate($id);

            if (! $donation) {
                throw new NotFoundHttpException(trans('item_donation.not_found'));
            }

            if ($donation->status !== ItemDonationStatus::PendingModeration) {
                throw ValidationException::withMessages([
                    'status' => [trans('item_donation.not_pending_moderation')],
                ]);
            }

            $oldStatus = $donation->status->value;

            $updated = $this->itemDonationRepo->update($donation, [
                'status' => $status,
                'rejection_reason' => $isApproved ? null : $trimmedReason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ], null);

            $this->auditLogService->record(
                $admin->id,
                $isApproved ? 'approve_item_donation' : 'reject_item_donation',
                ItemDonation::class,
                $updated->id,
                ['status' => $oldStatus],
                [
                    'status' => $status,
                    'rejection_reason' => $updated->rejection_reason,
                ],
                $trimmedReason
            );

            $this->notificationRepo->create([
                'user_id' => $updated->user_id,
                'target_role' => null,
                'title' => $isApproved
                    ? 'Donasi Barang Disetujui'
                    : 'Donasi Barang Ditolak',
                'message' => $isApproved
                    ? "Donasi barang \"{$updated->title}\" telah disetujui dan ditampilkan di katalog."
                    : "Donasi barang \"{$updated->title}\" ditolak. Alasan: {$trimmedReason}",
            ]);

            return ['item_donation' => $updated];
        });
    }

    public function delete(int $id, User $user): void
    {
        $donation = $this->findOwnedDonation($id, $user->id);

        $this->transactionManager->run(
            fn (): bool => $this->itemDonationRepo->delete($donation)
        );
    }

    private function ensureKycVerified(User $user): void
    {
        if ($user->fundraiser_status !== FundraiserStatus::APPROVED) {
            throw new AccessDeniedHttpException(self::KYC_REQUIRED_MESSAGE);
        }
    }

    private function findOwnedDonation(int $id, int $userId): ItemDonation
    {
        $donation = $this->itemDonationRepo->findById($id);

        if (! $donation) {
            throw new NotFoundHttpException(trans('item_donation.not_found'));
        }

        if ($donation->user_id !== $userId) {
            throw new AccessDeniedHttpException(trans('item_donation.unauthorized'));
        }

        return $donation;
    }

    private function findCategoryOrFail(int $categoryId): ItemCategory
    {
        $category = $this->itemDonationRepo->findCategoryById($categoryId);

        if (! $category) {
            throw ValidationException::withMessages([
                'item_category_id' => ['Kategori barang tidak ditemukan.'],
            ]);
        }

        return $category;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeMarketplaceFields(array $data, ?ItemDonation $existing): array
    {
        $normalized = $data;

        if (array_key_exists('tags', $normalized) && is_array($normalized['tags'])) {
            $tags = array_map(fn (mixed $tag): string => trim((string) $tag), $normalized['tags']);
            $tags = array_filter($tags, fn (string $tag): bool => $tag !== '');
            $normalized['tags'] = array_values(array_unique($tags));
        }

        if (array_key_exists('sku', $normalized)) {
            $sku = $normalized['sku'] !== null ? trim((string) $normalized['sku']) : null;
            $normalized['sku'] = $sku !== '' ? $sku : null;
        }

        if (array_key_exists('meetup_preferences', $normalized) && is_array($normalized['meetup_preferences'])) {
            $normalized['meetup_preferences'] = array_values(array_unique($normalized['meetup_preferences']));
        }

        $effectiveAvailability = $normalized['availability_type']
            ?? ($existing?->availability_type?->value ?? $existing?->availability_type)
            ?? ItemAvailabilityType::InStock->value;

        if (array_key_exists('availability_type', $normalized) || $existing === null) {
            $normalized['availability_type'] = $effectiveAvailability;
        }

        if ($effectiveAvailability === ItemAvailabilityType::SingleItem->value) {
            $normalized['quantity'] = 1;
        } elseif ($existing === null && empty($normalized['quantity'])) {
            $normalized['quantity'] = 1;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mergeWithExistingForValidation(ItemDonation $donation, array $data): array
    {
        return [
            'title' => $data['title'] ?? $donation->title,
            'item_category_id' => array_key_exists('item_category_id', $data) ? $data['item_category_id'] : $donation->item_category_id,
            'condition' => array_key_exists('condition', $data) ? $data['condition'] : ($donation->condition?->value ?? $donation->condition),
            'quantity' => $data['quantity'] ?? $donation->quantity,
            'pickup_city' => array_key_exists('pickup_city', $data) ? $data['pickup_city'] : $donation->pickup_city,
            'expired_at' => array_key_exists('expired_at', $data) ? $data['expired_at'] : $donation->expired_at?->toDateString(),
            'metadata' => array_key_exists('metadata', $data) ? $data['metadata'] : $donation->metadata,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensurePublishableFieldsPresent(array $data, ?ItemCategory $category): void
    {
        $errors = [];

        if (! $category) {
            $errors['item_category_id'] = ['Kategori barang wajib dipilih sebelum menerbitkan donasi.'];
        }

        if (empty($data['title']) || trim((string) $data['title']) === '') {
            $errors['title'] = ['Judul barang wajib diisi.'];
        }

        if (empty($data['condition'])) {
            $errors['condition'] = [trans('item_donation.condition_required')];
        }

        if (empty($data['pickup_city']) || trim((string) $data['pickup_city']) === '') {
            $errors['pickup_city'] = ['Lokasi kota/kabupaten wajib diisi sebelum menerbitkan donasi.'];
        }

        if ((int) ($data['quantity'] ?? 0) < 1) {
            $errors['quantity'] = [trans('item_donation.quantity_min')];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateCategoryRules(ItemCategory $category, array $data): void
    {
        $condition = (string) ($data['condition'] ?? '');
        $allowedConditions = is_array($category->allowed_conditions) ? $category->allowed_conditions : [];

        if (! empty($allowedConditions) && ! in_array($condition, $allowedConditions, true)) {
            throw ValidationException::withMessages([
                'condition' => ['Kondisi barang tidak diizinkan untuk kategori ini.'],
            ]);
        }

        $quantity = (int) ($data['quantity'] ?? 0);
        $minQuantity = max(1, (int) ($category->min_quantity ?? 1));

        if ($quantity < $minQuantity) {
            throw ValidationException::withMessages([
                'quantity' => ["Jumlah barang minimal untuk kategori ini adalah {$minQuantity}."],
            ]);
        }

        if ($category->requires_expiry) {
            if (empty($data['expired_at'])) {
                throw ValidationException::withMessages([
                    'expired_at' => ['Tanggal kedaluwarsa wajib diisi untuk kategori ini.'],
                ]);
            }

            $minDays = max(0, (int) ($category->min_expiry_days ?? 0));
            $minDate = Carbon::today()->addDays($minDays);
            $expiredAt = Carbon::parse($data['expired_at'])->startOfDay();

            if ($expiredAt->lt($minDate)) {
                throw ValidationException::withMessages([
                    'expired_at' => ["Tanggal kedaluwarsa minimal {$minDays} hari dari hari ini."],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>|null
     */
    private function extractImagePaths(array $data): ?array
    {
        if (array_key_exists('image_paths', $data)) {
            return is_array($data['image_paths']) ? array_values($data['image_paths']) : [];
        }

        if (array_key_exists('image_path', $data) && is_string($data['image_path']) && $data['image_path'] !== '') {
            return [$data['image_path']];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildPayload(
        int $userId,
        ?ItemCategory $category,
        array $data,
        bool $isCreate,
        string $targetStatus
    ): array {
        $payload = [
            'status' => $targetStatus,
        ];

        if ($isCreate) {
            $payload['user_id'] = $userId;
            $payload['pickup_radius_km'] = (int) ($data['pickup_radius_km'] ?? 3);
        }

        if ($targetStatus === ItemDonationStatus::PendingModeration->value) {
            $payload['rejection_reason'] = null;
            $payload['reviewed_by'] = null;
            $payload['reviewed_at'] = null;
        }

        $copyFields = [
            'item_category_id',
            'title',
            'description',
            'tags',
            'sku',
            'condition',
            'availability_type',
            'quantity',
            'pickup_province',
            'pickup_city',
            'pickup_district',
            'meetup_preferences',
            'expired_at',
            'metadata',
        ];

        foreach ($copyFields as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if ($isCreate || array_key_exists('item_category_id', $data)) {
            $payload['unit'] = $category?->default_unit ?: 'pcs';
        }

        if (array_key_exists('pickup_radius_km', $data) && $data['pickup_radius_km'] !== null) {
            $payload['pickup_radius_km'] = (int) $data['pickup_radius_km'];
        }

        if (array_key_exists('pickup_latitude', $data) && array_key_exists('pickup_longitude', $data)) {
            $payload['pickup_latitude'] = $data['pickup_latitude'] !== null
                ? round((float) $data['pickup_latitude'], 2)
                : null;
            $payload['pickup_longitude'] = $data['pickup_longitude'] !== null
                ? round((float) $data['pickup_longitude'], 2)
                : null;
        }

        return $payload;
    }
}
