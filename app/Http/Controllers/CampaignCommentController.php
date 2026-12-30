<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexCampaignCommentRequest;
use App\Http\Requests\StoreCampaignCommentRequest;
use App\Http\Resources\CampaignCommentCollection;
use App\Http\Resources\CampaignCommentResource;
use App\Services\CampaignCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignCommentController extends Controller
{
    public function __construct(private readonly CampaignCommentService $commentService) {}

    public function index(IndexCampaignCommentRequest $request, int $id): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 10);
            $comments = $this->commentService->getPublicByCampaignId($id, $perPage);

            return ResponseHelper::success(
                new CampaignCommentCollection($comments),
                trans('comment.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list campaign comments.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('comment.list_failed'), 500);
        }
    }

    public function replies(IndexCampaignCommentRequest $request, int $id): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 10);
            $replies = $this->commentService->getPublicRepliesByCommentId($id, $perPage);

            return ResponseHelper::success(
                new CampaignCommentCollection($replies),
                trans('comment.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list campaign comment replies.', ['comment_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('comment.list_failed'), 500);
        }
    }

    public function store(StoreCampaignCommentRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->commentService->create($id, $request->user()->id, $request->validated());

            return ResponseHelper::success(
                new CampaignCommentResource($result['comment']),
                trans('comment.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create campaign comment.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('comment.create_failed'), 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->commentService->delete($id, $request->user());

            return ResponseHelper::success(null, trans('comment.deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete campaign comment.', ['comment_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('comment.delete_failed'), 500);
        }
    }
}
