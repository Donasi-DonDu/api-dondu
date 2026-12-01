<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\FileStorageInterface;
use App\Enums\FundraiserStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAdminFundraiserVerificationRequest;
use App\Http\Requests\ReviewFundraiserApplicationRequest;
use App\Http\Resources\AdminFundraiserApplicationResource;
use App\Services\FundraiserVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class FundraiserVerificationController extends Controller
{
    public function __construct(
        private readonly FundraiserVerificationService $verificationService,
        private readonly FileStorageInterface $fileStorage,
    ) {}

    public function index(IndexAdminFundraiserVerificationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $applications = $this->verificationService->getPending((int) ($validated['per_page'] ?? 15));

        return ResponseHelper::success(
            AdminFundraiserApplicationResource::collection($applications),
            trans('fundraiser.pending_list_retrieved')
        );
    }

    public function show(int $id): JsonResponse
    {
        return ResponseHelper::success(
            new AdminFundraiserApplicationResource($this->verificationService->find($id)),
            trans('fundraiser.detail_retrieved')
        );
    }

    public function ktp(int $id): StreamedResponse
    {
        $application = $this->verificationService->find($id);

        return $this->streamPrivateDocument($application->ktp_image_url);
    }

    public function selfie(int $id): StreamedResponse
    {
        $application = $this->verificationService->find($id);

        return $this->streamPrivateDocument($application->selfie_image_path, trans('fundraiser.selfie_not_found'));
    }

    private function streamPrivateDocument(?string $path, ?string $notFoundMessage = null): StreamedResponse
    {
        $notFoundMessage ??= trans('fundraiser.ktp_not_found');

        if (! is_string($path) || $path === '' || ! $this->fileStorage->exists($path, 'private')) {
            throw new NotFoundHttpException($notFoundMessage);
        }

        return $this->fileStorage->response($path, 'private');
    }

    public function approve(ReviewFundraiserApplicationRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, FundraiserStatus::APPROVED->value);
    }

    public function reject(ReviewFundraiserApplicationRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, FundraiserStatus::REJECTED->value);
    }

    public function revision(ReviewFundraiserApplicationRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, FundraiserStatus::REVISION_NEEDED->value);
    }

    private function review(ReviewFundraiserApplicationRequest $request, int $id, string $status): JsonResponse
    {
        try {
            $application = $this->verificationService->review(
                $id,
                $status,
                $request->validated('admin_notes'),
                $request->user()?->id
            );

            return ResponseHelper::success(
                new AdminFundraiserApplicationResource($application),
                trans("fundraiser.{$status}")
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to review fundraiser application.', ['application_id' => $id, 'status' => $status, 'exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.review_failed'), 500);
        }
    }
}
