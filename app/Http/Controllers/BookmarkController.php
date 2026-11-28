<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexBookmarkRequest;
use App\Http\Requests\StoreBookmarkRequest;
use App\Http\Resources\PublicCampaignCollection;
use App\Services\BookmarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class BookmarkController extends Controller
{
    public function __construct(private readonly BookmarkService $bookmarkService) {}

    public function index(IndexBookmarkRequest $request): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 15);
            $campaigns = $this->bookmarkService->getBookmarkedCampaigns($request->user()->id, $perPage);

            return ResponseHelper::success(
                new PublicCampaignCollection($campaigns),
                trans('bookmark.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list bookmarked campaigns.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('bookmark.list_failed'), 500);
        }
    }

    public function store(StoreBookmarkRequest $request): JsonResponse
    {
        try {
            $result = $this->bookmarkService->store(
                $request->user()->id,
                (int) $request->validated()['campaign_id']
            );

            return ResponseHelper::success($result, trans('bookmark.created'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to bookmark campaign.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('bookmark.create_failed'), 500);
        }
    }

    public function destroy(Request $request, int $campaignId): JsonResponse
    {
        try {
            $result = $this->bookmarkService->destroy($request->user()->id, $campaignId);

            return ResponseHelper::success($result, trans('bookmark.deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to remove campaign bookmark.', ['campaign_id' => $campaignId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('bookmark.delete_failed'), 500);
        }
    }
}
