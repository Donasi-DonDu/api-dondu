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

    /** @param array<string, mixed> $data */
    public function submitAutomated(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('fundraiser.admin_cannot_submit'));
        }

        if ($this->applicationRepository->findPendingOrApprovedByUserId($user->id)) {
            throw new ConflictHttpException(trans('fundraiser.already_submitted'));
        }

        $kyc = $this->kycVerificationService->verify($data['ktp_image'], $data['selfie_image']);
        $this->validateKycResult($kyc);
        $ktpPath = $this->fileStorage->store($data['ktp_image'], 'fundraiser/ktp/'.$user->id, 'private');
        $selfiePath = $this->fileStorage->store($data['selfie_image'], 'fundraiser/selfie/'.$user->id, 'private');

        try {
            return $this->transactionManager->run(function () use ($user, $data, $kyc, $ktpPath, $selfiePath): FundraiserApplication {
                $lockedUser = $this->userRepository->findByIdForUpdate($user->id) ?? $user;

                if ($this->applicationRepository->findPendingOrApprovedByUserId($lockedUser->id)) {
                    throw new ConflictHttpException(trans('fundraiser.already_submitted'));
                }

                $extractedNik = $kyc['extracted_nik'] ?? null;

                $application = $this->applicationRepository->create([
                    'user_id' => $lockedUser->id,
                    'full_name' => $data['full_name'],
                    'nik' => $extractedNik,
                    'ktp_number' => $extractedNik,
                    'ktp_image_path' => $ktpPath,
                    'ktp_image_url' => $ktpPath,
                    'selfie_image_path' => $selfiePath,
                    'agreed_terms' => true,
                    'extracted_nik' => $extractedNik,
                    'face_detected_in_ktp' => $kyc['face_detected_in_ktp'] ?? false,
                    'face_detected_in_selfie' => $kyc['face_detected_in_selfie'] ?? false,
                    'face_similarity_score' => $kyc['similarity_score'] ?? null,
                    'face_matched' => $kyc['is_matched'] ?? false,
                    'kyc_notes' => $kyc['kyc_notes'] ?? null,
                    'status' => FundraiserStatus::Pending->value,
                ]);

            $this->userRepository->updateFundraiserStatus($lockedUser, FundraiserStatus::PENDING_VERIFICATION->value);
            $this->userRepository->updateFundraiserStatus($user, FundraiserStatus::PENDING_VERIFICATION->value);
            $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

                return $application;
            });
        } catch (\Throwable $e) {
            $this->fileStorage->delete($ktpPath, 'private');
            $this->fileStorage->delete($selfiePath, 'private');

            throw $e;
        }
    }

    /** @param array<string, mixed>|null $kyc */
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

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.admin_cannot_submit'),
            ]);
        }

        return $this->transactionManager->run(function () use ($user, $data): FundraiserApplication {
            $lockedUser = $this->userRepository->findByIdForUpdate($user->id) ?? $user;

            if ($lockedUser->fundraiser_status === FundraiserStatus::APPROVED) {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.already_approved'),
                ]);
            }

            if (
                in_array($lockedUser->fundraiser_status, [FundraiserStatus::PENDING_VERIFICATION, FundraiserStatus::Pending], true)
                || $this->applicationRepository->findPendingOrApprovedByUserId($lockedUser->id) !== null
            ) {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.already_submitted'),
                ]);
            }

            $otpRecord = $this->otpRepository->findByUserId($lockedUser->id);

            if ($otpRecord === null || $otpRecord->verified_at === null) {
                throw ValidationException::withMessages([
                    'otp' => trans('fundraiser.otp_not_verified'),
                ]);
            }

            $userData = array_intersect_key($data, array_flip(['name', 'phone', 'address']));
            $applicationData = array_diff_key($data, array_flip(['name', 'phone', 'address']));
            $application = $this->applicationRepository->findLatestByUserId($lockedUser->id);

            if (in_array($application?->status, [FundraiserStatus::REJECTED, FundraiserStatus::REVISION_NEEDED], true)) {
                $application = $this->applicationRepository->update($application, [
                    ...$applicationData,
                    'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                    'admin_notes' => null,
                    'rejection_reason' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ]);
            } else {
                $application = $this->applicationRepository->create([
                    ...$applicationData,
                    'user_id' => $lockedUser->id,
                    'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                ]);
            }

            $this->otpRepository->deleteByUserId($lockedUser->id);

            if ($userData !== []) {
                $this->userRepository->updateProfile($lockedUser, $userData);
            }

            $this->userRepository->updateFundraiserStatus($lockedUser, FundraiserStatus::PENDING_VERIFICATION->value);
            $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

            return $application;
        });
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

        return $this->transactionManager->run(function () use ($id, $status, $adminNotes, $adminId): FundraiserApplication {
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

            $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

            return $application;
        });
    }
}
