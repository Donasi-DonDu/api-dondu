<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\SubmitFundraiserVerificationRequest;
use App\Http\Requests\VerifyFundraiserKycRequest;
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
        $emailVerified = $this->verificationService->isEmailOtpVerified($user, $application);

        return ResponseHelper::success(
            new FundraiserVerificationResource([
                'user' => $user,
                'application' => $application,
                'email_verified' => $emailVerified,
            ]),
            trans('fundraiser.status_retrieved')
        );
    }

    public function verifyKyc(VerifyFundraiserKycRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->verifyKyc($request->user(), $request->validated());

            return ResponseHelper::success(
                new FundraiserVerificationResource($application),
                trans('fundraiser.kyc_verified')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to verify fundraiser KYC.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.kyc_failed'), 500);
        }
    }

    public function submit(SubmitFundraiserVerificationRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->submit($request->user(), $request->validated());

            return ResponseHelper::success(
                new FundraiserVerificationResource($application),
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
}
