<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreFundraiserApplicationRequest;
use App\Http\Requests\StoreFundraiserVerificationRequest;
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

    public function storeAutomated(StoreFundraiserVerificationRequest $request): JsonResponse
    {
        try {
            $application = $this->verificationService->submitAutomated($request->user(), $request->validated());

            return ResponseHelper::success(new FundraiserVerificationResource($application), trans('fundraiser.submitted'), 201);
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to submit automated fundraiser verification.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.submit_failed'), 500);
        }
    }

    public function me(Request $request): JsonResponse
    {
        $application = $this->verificationService->getStatus($request->user());

        return ResponseHelper::success(
            $application ? new FundraiserVerificationResource($application) : null,
            trans('fundraiser.status_retrieved')
        );
    }
}
