<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\PrepareFundraiserVerificationRequest;
use App\Http\Requests\StoreFundraiserApplicationRequest;
use App\Http\Requests\VerifyFundraiserFaceRequest;
use App\Http\Resources\FundraiserApplicationResource;
use App\Http\Resources\FundraiserVerificationResource;
use App\Services\FundraiserVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FundraiserVerificationController extends Controller
{
    public function __construct(private readonly FundraiserVerificationService $verificationService) {}

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $application = $this->verificationService->getStatus($user);

        return ResponseHelper::success(
            new FundraiserVerificationResource(['user' => $user, 'application' => $application]),
            trans('fundraiser.status_retrieved')
        );
    }

    public function store(StoreFundraiserApplicationRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->submit($request->user(), $request->validated());

            return ResponseHelper::success(
                new FundraiserApplicationResource($application),
                trans('fundraiser.submitted'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to submit fundraiser verification.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.submit_failed'), 500);
        }
    }

    public function prepare(PrepareFundraiserVerificationRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->prepare(
                $request->user(),
                $request->validated('ktp_image_url'),
                $request->validated()
            );

            return ResponseHelper::success(
                new FundraiserApplicationResource($application),
                $application->ocr_status === 'manual_review'
                    ? trans('fundraiser.manual_review_required')
                    : trans('fundraiser.ocr_completed')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to process identity OCR.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.ocr_failed'), 422);
        }
    }

    public function verifyFace(VerifyFundraiserFaceRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->verifyFace(
                $request->user(),
                $request->validated('selfie_image_path')
            );

            return ResponseHelper::success(
                new FundraiserApplicationResource($application),
                trans('fundraiser.face_verified')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to verify fundraiser face.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.face_verification_service_failed'), 422);
        }
    }
}
