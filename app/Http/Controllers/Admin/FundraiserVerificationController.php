<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewFundraiserApplicationRequest;
use App\Http\Resources\FundraiserApplicationResource;
use App\Services\FundraiserVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FundraiserVerificationController extends Controller
{
    public function __construct(private readonly FundraiserVerificationService $verificationService) {}

    public function index(Request $request): JsonResponse
    {
        $applications = $this->verificationService->getPending((int) $request->input('per_page', 15));

        return ResponseHelper::success(
            FundraiserApplicationResource::collection($applications),
            trans('fundraiser.pending_list_retrieved')
        );
    }

    public function show(int $id): JsonResponse
    {
        try {
            return ResponseHelper::success(
                new FundraiserApplicationResource($this->verificationService->find($id)),
                trans('fundraiser.detail_retrieved')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        }
    }

    public function approve(ReviewFundraiserApplicationRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, 'approved');
    }

    public function reject(ReviewFundraiserApplicationRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, 'ditolak');
    }

    private function review(ReviewFundraiserApplicationRequest $request, int $id, string $status): JsonResponse
    {
        try {
            $application = $this->verificationService->review($id, $status, $request->validated('admin_notes'));

            return ResponseHelper::success(
                new FundraiserApplicationResource($application),
                trans("fundraiser.{$status}")
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('fundraiser.review_failed').'. '.$th->getMessage(), 500);
        }
    }
}
