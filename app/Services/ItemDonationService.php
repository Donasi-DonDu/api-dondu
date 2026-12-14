<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\FundraiserStatus;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\MedicineType;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use App\Repositories\Contracts\ItemDonationInterface;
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
    public function findDetail(int $id): array
    {
        $donation = $this->itemDonationRepo->findByIdWithRelations($id);

        if (! $donation) {
            throw new NotFoundHttpException(trans('item_donation.not_found'));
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

        $category = $this->findCategoryOrFail((int) $data['item_category_id']);
        $this->validateCategoryRules($category, $data);

        $imagePaths = $this->extractImagePaths($data);
        $payload = $this->buildPayload($user->id, $category, $data, isCreate: true);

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

        $categoryId = (int) ($data['item_category_id'] ?? $donation->item_category_id);
        $category = $this->findCategoryOrFail($categoryId);

        $merged = [
            'condition' => $data['condition'] ?? ($donation->condition?->value ?? $donation->condition),
            'quantity' => $data['quantity'] ?? $donation->quantity,
            'expired_at' => array_key_exists('expired_at', $data) ? $data['expired_at'] : $donation->expired_at?->toDateString(),
            'metadata' => array_key_exists('metadata', $data) ? $data['metadata'] : $donation->metadata,
        ];

        $this->validateCategoryRules($category, $merged);

        $imagePaths = $this->extractImagePaths($data);
        $payload = $this->buildPayload($user->id, $category, $data, isCreate: false);

        $updated = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->update($donation, $payload, $imagePaths)
        );

        return ['item_donation' => $updated];
    }

    /**
     * @return array{item_donation: ItemDonation}
     */
    public function updateStatus(int $id, User $user, string $status): array
    {
        $donation = $this->findOwnedDonation($id, $user->id);

        $updated = $this->transactionManager->run(
            fn (): ItemDonation => $this->itemDonationRepo->updateStatus($donation, $status)
        );

        return ['item_donation' => $updated];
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

        if ($category->requires_medicine_type) {
            if (! in_array($condition, [ItemCondition::New->value, ItemCondition::Sealed->value], true)) {
                throw ValidationException::withMessages([
                    'condition' => ['Obat-obatan dan kesehatan hanya boleh dalam kondisi baru atau tersegel.'],
                ]);
            }

            $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
            $medicineType = $metadata['medicine_type'] ?? null;
            $validMedicineTypes = array_column(MedicineType::cases(), 'value');

            if (! is_string($medicineType) || ! in_array($medicineType, $validMedicineTypes, true)) {
                throw ValidationException::withMessages([
                    'metadata.medicine_type' => ['Jenis obat (metadata.medicine_type) wajib diisi dan valid.'],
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
    private function buildPayload(int $userId, ItemCategory $category, array $data, bool $isCreate): array
    {
        $payload = [];

        if ($isCreate) {
            $payload['user_id'] = $userId;
            $payload['status'] = ItemDonationStatus::Available->value;
            $payload['pickup_radius_km'] = (int) ($data['pickup_radius_km'] ?? 3);
        }

        $copyFields = [
            'item_category_id',
            'title',
            'description',
            'condition',
            'quantity',
            'pickup_province',
            'pickup_city',
            'pickup_district',
            'expired_at',
            'metadata',
        ];

        foreach ($copyFields as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if ($isCreate || array_key_exists('item_category_id', $data)) {
            $payload['unit'] = $category->default_unit ?: 'pcs';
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
