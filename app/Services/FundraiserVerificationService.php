<?php

namespace App\Services;

use App\Contracts\FaceVerificationInterface;
use App\Contracts\IdentityOcrInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FundraiserVerificationService
{
    public function __construct(
        private readonly FundraiserApplicationInterface $applicationRepository,
        private readonly UserInterface $userRepository,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuditLogService $auditLogService,
        private readonly IdentityOcrInterface $identityOcr,
        private readonly FaceVerificationInterface $faceVerification,
    ) {}

    public function getStatus(User $user): ?FundraiserApplication
    {
        return $this->applicationRepository->findLatestByUserId($user->id);
    }

    public function submit(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.admin_cannot_submit'),
            ]);
        }

        if ($user->fundraiser_status === FundraiserStatus::APPROVED) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_approved'),
            ]);
        }

        if ($user->fundraiser_status === FundraiserStatus::PENDING_VERIFICATION) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_submitted'),
            ]);
        }

        return $this->transactionManager->run(function () use ($user, $data): FundraiserApplication {
            $application = $this->applicationRepository->findLatestByUserId($user->id);

            if (! $application || $application->status !== FundraiserStatus::DRAFT || $application->verification_stage !== 'face_verified') {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.face_verification_required'),
                ]);
            }

            $ocrData = is_array($application->ocr_data) ? $application->ocr_data : [];
            $userData = array_filter([
                'name' => $ocrData['name'] ?? null,
                'address' => $ocrData['address'] ?? null,
                'phone' => $data['phone'] ?? null,
            ], static fn (mixed $value): bool => is_string($value) && $value !== '');

            $application = $this->applicationRepository->update($application, [
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_account_name' => $data['bank_account_name'] ?? null,
                'agreed_terms' => true,
                'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                'verification_stage' => 'pending_review',
                'admin_notes' => null,
                'reviewed_at' => null,
            ]);

            if ($userData !== []) {
                $this->userRepository->updateProfile($user, $userData);
            }

            $this->userRepository->updateFundraiserStatus($user, FundraiserStatus::PENDING_VERIFICATION->value);

            return $application;
        });
    }

    public function prepare(User $user, string $ktpPath, array $identityData = []): FundraiserApplication
    {
        if ($user->isAdmin() || $user->fundraiser_status === FundraiserStatus::APPROVED || $user->fundraiser_status === FundraiserStatus::PENDING_VERIFICATION) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.cannot_restart'),
            ]);
        }

        $ocr = $this->identityOcr->extract($ktpPath, $identityData);
        $hasValidatedNik = $ocr['nik'] !== '';

        return $this->transactionManager->run(function () use ($user, $ktpPath, $ocr, $hasValidatedNik): FundraiserApplication {
            $application = $this->applicationRepository->findLatestByUserId($user->id);
            $data = [
                'user_id' => $user->id,
                'ktp_number' => $hasValidatedNik ? $ocr['nik'] : null,
                'ktp_image_url' => $ktpPath,
                'ocr_data' => [...$ocr['fields'], 'nik' => $ocr['nik'], 'name' => $ocr['name']],
                'ocr_confidence' => $ocr['confidence'],
                'ocr_status' => $hasValidatedNik ? 'completed' : 'manual_review',
                'verification_stage' => 'ocr_completed',
                'selfie_image_path' => null,
                'face_status' => null,
                'face_match_score' => null,
                'liveness_score' => null,
                'identity_confirmed_at' => $hasValidatedNik ? now() : null,
                'face_verified_at' => null,
                'status' => FundraiserStatus::DRAFT->value,
                'admin_notes' => null,
                'reviewed_at' => null,
            ];

            return $application && in_array($application->status, [FundraiserStatus::DRAFT, FundraiserStatus::REJECTED, FundraiserStatus::REVISION_NEEDED], true)
                ? $this->applicationRepository->update($application, $data)
                : $this->applicationRepository->create($data);
        });
    }

    public function verifyFace(User $user, string $selfiePath): FundraiserApplication
    {
        $application = $this->applicationRepository->findLatestByUserId($user->id);

        if (! $application || $application->status !== FundraiserStatus::DRAFT || $application->verification_stage !== 'ocr_completed') {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.ocr_required'),
            ]);
        }

        $result = $this->faceVerification->verify($application->ktp_image_url, $selfiePath);

        return $this->transactionManager->run(function () use ($application, $selfiePath, $result): FundraiserApplication {
            if (! $result['matched'] || ! $result['liveness_passed']) {
                $this->applicationRepository->update($application, [
                    'selfie_image_path' => $selfiePath,
                    'face_status' => 'failed',
                    'face_match_score' => $result['match_score'],
                    'liveness_score' => $result['liveness_score'],
                ]);

                throw ValidationException::withMessages([
                    'selfie_image_path' => trans('fundraiser.face_verification_failed'),
                ]);
            }

            return $this->applicationRepository->update($application, [
                'selfie_image_path' => $selfiePath,
                'face_status' => ($result['manual_review'] ?? false) ? 'manual_review' : 'passed',
                'face_match_score' => $result['match_score'],
                'liveness_score' => $result['liveness_score'],
                'verification_stage' => 'face_verified',
                'face_verified_at' => now(),
            ]);
        });
    }

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        return $this->applicationRepository->getPending($perPage);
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
            $application = $this->find($id);

            if ($application->status !== FundraiserStatus::PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.not_pending'),
                ]);
            }

            $oldStatus = $application->status->value;

            $application = $this->applicationRepository->update($application, [
                'status' => $status,
                'verification_stage' => $status === FundraiserStatus::APPROVED->value ? 'approved' : $status,
                'admin_notes' => $adminNotes,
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
    }
}
