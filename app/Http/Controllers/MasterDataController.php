<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Resources\MasterDataResource;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class MasterDataController extends Controller
{
    public function __construct(private readonly MasterDataService $masterDataService) {}

    public function __invoke(): JsonResponse
    {
        try {
            $data = $this->masterDataService->getMasterData();

            return ResponseHelper::success(
                new MasterDataResource($data),
                trans('master_data.retrieved')
            );
        } catch (Throwable $th) {
            Log::error('Failed to retrieve master data.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('master_data.failed'), 500);
        }
    }
}
