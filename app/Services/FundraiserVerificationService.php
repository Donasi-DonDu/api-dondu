<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\FileStorageInterface;
use App\Contracts\FundraiserVerificationServiceInterface;
use App\Contracts\KycVerificationServiceInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\FundraiserVerificationOtpInterface;
use App\Repositories\Contracts\FundraiserVerificationRepositoryInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FundraiserVerificationService implements FundraiserVerificationServiceInterface
{
    public function __construct(
        private readonly FundraiserVerificationRepositoryInterface $applicationRepository,
        private readonly UserInterface $userRepository,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuditLogService $auditLogService,
        private readonly KycVerificationServiceInterface $kycVerificationService,
        private readonly FileStorageInterface $fileStorage,
        private readonly FundraiserVerificationOtpInterface $otpRepository,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function verifyKyc(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('fundraiser.admin_cannot_submit'));
        }

        // M-4: Guard/lock to prevent concurrent duplicate KYC calls for the same user
        $lockKey = "kyc_verification:{$user->id}";
        $lock = $this->cacheManager->lock($lockKey, 150);

        if (! $lock->get()) {
            throw new ConflictHttpException(trans('fundraiser.kyc_already_in_progress'));
        }

        try {
            if ($this->applicationRepository->findPendingOrApprovedByUserId($user->id)) {
                throw new ConflictHttpException(trans('fundraiser.already_submitted'));
            }

            $otpRecord = $this->otpRepository->findByUserId($user->id);
            $existingLatest = $this->applicationRepository->findLatestByUserId($user->id);

            if (($otpRecord === null || $otpRecord->verified_at === null) && $existingLatest?->email_verified_at === null) {
                throw ValidationException::withMessages([
                    'otp' => trans('fundraiser.otp_not_verified'),
                ]);
            }

            $kyc = $this->kycVerificationService->verify($data['ktp_image'], $data['selfie_image']);
            $this->validateKycResult($kyc);

            $ktpPath = null;
            $selfiePath = null;
            $oldPaths = [];

            try {
                // M-4: Wrap file storage in try/catch for proper cleanup
                $ktpPath = $this->fileStorage->store($data['ktp_image'], 'fundraiser/ktp/'.$user->id, 'private');
                $selfiePath = $this->fileStorage->store($data['selfie_image'], 'fundraiser/selfie/'.$user->id, 'private');

                $application = $this->transactionManager->run(function () use ($user, $kyc, $ktpPath, $selfiePath, &$oldPaths): FundraiserApplication {
                    $lockedUser = $this->userRepository->findByIdForUpdate($user->id) ?? $user;

                    if ($this->applicationRepository->findPendingOrApprovedByUserId($lockedUser->id)) {
                        throw new ConflictHttpException(trans('fundraiser.already_submitted'));
                    }

                    $otpRecord = $this->otpRepository->findByUserId($lockedUser->id);
                    $existing = $this->applicationRepository->findLatestByUserId($lockedUser->id);
                    $extractedNik = $kyc['extracted_nik'] ?? null;

                    $payload = [
                        'ktp_number' => $extractedNik,
                        'ktp_image_path' => $ktpPath,
                        'ktp_image_url' => $ktpPath,
                        'selfie_image_path' => $selfiePath,
                        'extracted_nik' => $extractedNik,
                        'face_detected_in_ktp' => $kyc['face_detected_in_ktp'] ?? false,
                        'face_detected_in_selfie' => $kyc['face_detected_in_selfie'] ?? false,
                        'face_similarity_score' => $kyc['similarity_score'] ?? null,
                        'face_matched' => $kyc['is_matched'] ?? false,
                        'kyc_notes' => $kyc['kyc_notes'] ?? null,
                        'email_verified_at' => $existing?->email_verified_at ?? $otpRecord?->verified_at ?? now(),
                        'status' => FundraiserStatus::DRAFT->value,
                    ];

                    if ($existing !== null && in_array($existing->status, [
                        FundraiserStatus::DRAFT,
                        FundraiserStatus::REVISION_NEEDED,
                        FundraiserStatus::REJECTED,
                    ], true)) {
                        if ($existing->ktp_image_path !== null && $existing->ktp_image_path !== $ktpPath) {
                            $oldPaths[] = $existing->ktp_image_path;
                        }
                        if ($existing->selfie_image_path !== null && $existing->selfie_image_path !== $selfiePath) {
                            $oldPaths[] = $existing->selfie_image_path;
                        }

                        if (in_array($existing->status, [FundraiserStatus::REVISION_NEEDED, FundraiserStatus::REJECTED], true)) {
                            $payload['admin_notes'] = null;
                            $payload['rejection_reason'] = null;
                            $payload['reviewed_by'] = null;
                            $payload['reviewed_at'] = null;
                        }

                        return $this->applicationRepository->update($existing, $payload);
                    }

                    return $this->applicationRepository->create([
                        ...$payload,
                        'user_id' => $lockedUser->id,
                        'agreed_terms' => false,
                    ]);
                });
            } catch (\Throwable $e) {
                // M-4: Cleanup orphan files on failure
                if ($ktpPath !== null) {
                    $this->fileStorage->delete($ktpPath, 'private');
                }
                if ($selfiePath !== null) {
                    $this->fileStorage->delete($selfiePath, 'private');
                }

                throw $e;
            }

            foreach ($oldPaths as $oldPath) {
                $this->fileStorage->delete($oldPath, 'private');
            }

            return $application;
        } finally {
            // Release lock in any case
            $lock->release();
        }
    }

    private function validateKycResult(?array $kyc): void
    {
        if ($kyc === null || ! array_key_exists('face_detected_in_ktp', $kyc) || ! array_key_exists('face_detected_in_selfie', $kyc) || ! array_key_exists('is_matched', $kyc)) {
            throw ValidationException::withMessages(['kyc' => trans('fundraiser.kyc_failed')]);
        }

        if ($kyc['face_detected_in_ktp'] !== true) {
            throw ValidationException::withMessages(['ktp_image' => trans('fundraiser.ktp_face_not_detected')]);
        }

        if ($kyc['face_detected_in_selfie'] !== true) {
            throw ValidationException::withMessages(['selfie_image' => trans('fundraiser.selfie_face_not_detected')]);
        }

        if ($kyc['is_matched'] !== true) {
            throw ValidationException::withMessages(['selfie_image' => trans('fundraiser.face_not_matched')]);
        }
    }

    public function getStatus(User $user): ?FundraiserApplication
    {
        return $this->applicationRepository->findLatestByUserId($user->id);
    }

    public function isEmailOtpVerified(User $user, ?FundraiserApplication $application = null): bool
    {
        if ($application?->email_verified_at !== null) {
            return true;
        }

        $otpRecord = $this->otpRepository->findByUserId($user->id);

        return $otpRecord !== null && $otpRecord->verified_at !== null;
    }

    public function submit(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('fundraiser.admin_cannot_submit'));
        }

        $application = $this->transactionManager->run(function () use ($user, $data): FundraiserApplication {
            $lockedUser = $this->userRepository->findByIdForUpdate($user->id) ?? $user;

            if ($this->applicationRepository->findPendingOrApprovedByUserId($lockedUser->id) !== null) {
                throw new ConflictHttpException(trans('fundraiser.already_submitted'));
            }

            $application = $this->applicationRepository->findLatestByUserId($lockedUser->id);

            if (
                $application === null
                || ! in_array($application->status, [FundraiserStatus::DRAFT, FundraiserStatus::REVISION_NEEDED], true)
                || empty($application->ktp_image_path)
                || empty($application->selfie_image_path)
                || $application->face_matched !== true
            ) {
                throw ValidationException::withMessages([
                    'kyc' => trans('fundraiser.kyc_not_completed'),
                ]);
            }

            $otpRecord = $this->otpRepository->findByUserId($lockedUser->id);

            if ($application->email_verified_at === null && ($otpRecord === null || $otpRecord->verified_at === null)) {
                throw ValidationException::withMessages([
                    'otp' => trans('fundraiser.otp_not_verified'),
                ]);
            }

            $extractedNik = preg_replace('/\D+/', '', (string) $application->extracted_nik);
            $normalizedNik = preg_replace('/\D+/', '', (string) $data['nik']);

            if ($extractedNik === '' || $normalizedNik !== $extractedNik) {
                throw ValidationException::withMessages([
                    'nik' => trans('fundraiser.nik_mismatch'),
                ]);
            }

            $applicationNumber = $application->application_number
                ?? 'PG-'.str_pad((string) $application->id, 6, '0', STR_PAD_LEFT);

            $application = $this->applicationRepository->update($application, [
                'application_number' => $applicationNumber,
                'full_name' => $data['full_name'],
                'nik' => $normalizedNik,
                'ktp_number' => $extractedNik,
                'birth_place' => $data['birth_place'],
                'birth_date' => $data['birth_date'],
                'phone' => $data['phone'],
                'ktp_address' => $data['ktp_address'],
                'gender' => $data['gender'],
                'bank_name' => $data['bank_name'],
                'bank_account_number' => $data['bank_account_number'],
                'bank_account_holder' => $data['bank_account_holder'],
                'bank_account_name' => $data['bank_account_holder'],
                'agreed_terms' => true,
                'email_verified_at' => $application->email_verified_at ?? $otpRecord?->verified_at ?? now(),
                'submitted_at' => now(),
                // M-5: Use PENDING_VERIFICATION as canonical status; legacy 'pending' handled in queries
                'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                'admin_notes' => null,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $this->otpRepository->deleteByUserId($lockedUser->id);
            $this->userRepository->updateFundraiserStatus($lockedUser, FundraiserStatus::PENDING_VERIFICATION->value);

            return $application;
        });

        $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

        return $application;
    }

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        return $this->applicationRepository->getPending($perPage);
    }

    public function getFiltered(?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->applicationRepository->paginate($status, $perPage);
    }

    public function find(int $id): FundraiserApplication
    {
        $application = $this->applicationRepository->findById($id);

        if (! $application) {
            throw new NotFoundHttpException(trans('fundraiser.not_found'));
        }

        return $application;
    }

    public function review(int $id, string $status, ?string $adminNotes = null, ?int $adminId = null): FundraiserApplication
    {
        if (! in_array($status, [
            FundraiserStatus::APPROVED->value,
            FundraiserStatus::REJECTED->value,
            FundraiserStatus::REVISION_NEEDED->value,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => trans('fundraiser.status_invalid'),
            ]);
        }

        $application = $this->transactionManager->run(function () use ($id, $status, $adminNotes, $adminId): FundraiserApplication {
            $application = $this->applicationRepository->findByIdForUpdate($id);

            if (! $application) {
                throw new NotFoundHttpException(trans('fundraiser.not_found'));
            }

            if (! in_array($application->status, [FundraiserStatus::Pending, FundraiserStatus::PENDING_VERIFICATION], true)) {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.not_pending'),
                ]);
            }

            $oldStatus = $application->status->value;

            $application = $this->applicationRepository->update($application, [
                'status' => $status,
                'admin_notes' => $adminNotes,
                'rejection_reason' => $status === FundraiserStatus::REJECTED->value ? $adminNotes : null,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            $this->userRepository->updateFundraiserStatus($application->user, $status);

            $action = match ($status) {
                FundraiserStatus::APPROVED->value => 'approve',
                FundraiserStatus::REJECTED->value => 'reject',
                default => 'revision',
            };

            $this->auditLogService->record(
                $adminId,
                $action,
                FundraiserApplication::class,
                $application->id,
                ['status' => $oldStatus],
                ['status' => $status],
                $adminNotes
            );

            return $application;
        });

        $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

        return $application;
    }
}
