<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexCatalogCommentRequest;
use App\Http\Requests\StoreCatalogCommentRequest;
use App\Http\Requests\UpdateCatalogCommentRequest;
use App\Http\Resources\CatalogCommentResource;
use App\Services\CatalogCommentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CatalogCommentController extends Controller
{
    public function __construct(private readonly CatalogCommentService $catalogCommentService) {}

    public function index(IndexCatalogCommentRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $comments = $this->catalogCommentService->getAll((int) ($data['per_page'] ?? 15));

            return ResponseHelper::success(
                CatalogCommentResource::collection($comments),
                trans('catalog_comment.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list catalog comments.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('catalog_comment.list_failed'), 500);
        }
    }

    public function store(StoreCatalogCommentRequest $request): JsonResponse
    {
        try {
            $comment = $this->catalogCommentService->create(
                (int) $request->user()->id,
                $request->validated('comment')
            );

            return ResponseHelper::success(
                new CatalogCommentResource($comment),
                trans('catalog_comment.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create catalog comment.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('catalog_comment.create_failed'), 500);
        }
    }

    public function update(UpdateCatalogCommentRequest $request, int $id): JsonResponse
    {
        try {
            $comment = $this->catalogCommentService->update(
                $id,
                (int) $request->user()->id,
                $request->validated('comment')
            );

            return ResponseHelper::success(
                new CatalogCommentResource($comment),
                trans('catalog_comment.updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (AuthorizationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 403);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update catalog comment.', ['comment_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('catalog_comment.update_failed'), 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->catalogCommentService->delete($id, (int) $request->user()->id);

            return ResponseHelper::success(null, trans('catalog_comment.deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (AuthorizationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 403);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete catalog comment.', ['comment_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('catalog_comment.delete_failed'), 500);
        }
    }
}
