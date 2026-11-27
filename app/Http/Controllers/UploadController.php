<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\UploadType;
use App\Http\Requests\UploadFileRequest;
use App\Http\Resources\UploadResource;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class UploadController extends Controller
{
    public function __construct(private readonly UploadService $uploadService) {}

    public function __invoke(UploadFileRequest $request): JsonResponse
    {
        try {
            $type = UploadType::from($request->validated('type'));
            $result = $this->uploadService->upload($request->user(), $request->file('file'), $type);

            return ResponseHelper::success(new UploadResource($result), trans('upload.uploaded'), 201);
        } catch (Throwable $th) {
            Log::error('Failed to upload file.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('upload.failed'), 500);
        }
    }
}
