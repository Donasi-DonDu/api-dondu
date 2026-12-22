<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexPublicCampaignRequest;
use App\Http\Resources\PublicCampaignCollection;
use App\Http\Resources\PublicCampaignResource;
use App\Services\CampaignService;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PublicCampaignController extends Controller
{
    public function __construct(
        private readonly CampaignService $campaignService,
        private readonly MasterDataService $masterDataService,
    ) {}

    public function index(IndexPublicCampaignRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'category_id' => $validated['category_id'] ?? null,
                'donation_type' => $validated['donation_type'] ?? null,
                'city' => $validated['city'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'search' => $validated['search'] ?? null,
                'exclude_id' => $validated['exclude_id'] ?? null,
                'sort' => $validated['sort'] ?? 'latest',
                'user_id' => $request->user('sanctum')?->id,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $campaigns = $this->campaignService->getPublic($filters, $perPage);

            $additionalMeta = $request->boolean('include_filters')
                ? ['filters' => $this->campaignFilterOptions()]
                : null;

            return ResponseHelper::success(
                new PublicCampaignCollection($campaigns),
                trans('campaign.list_success'),
                200,
                $additionalMeta,
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list public campaigns.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.list_failed'), 500);
        }
    }

    private function campaignFilterOptions(): array
    {
        $categories = $this->masterDataService->getMasterData()['campaign_categories']
            ->map(static fn ($category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
            ])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'search' => true,
            'category_id' => true,
            'donation_type' => ['money'],
            'sort' => ['latest', 'ending_soon', 'most_funded', 'most_donors'],
        ];
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $userId = $request->user('sanctum')?->id;
            $result = $this->campaignService->findPublicById($id, $userId);

            return ResponseHelper::success(
                new PublicCampaignResource($result['campaign']),
                trans('campaign.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve public campaign detail.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.detail_failed'), 500);
        }
    }
}
