<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        $user = $this->profileService->getProfile($request->user());
        $data = new ProfileResource($user);

        return ResponseHelper::success($data, trans('profile.retrieved'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $updatedUser = $this->profileService->updateProfile($request->user(), $request->validated());
        $data = new ProfileResource($updatedUser);

        return ResponseHelper::success($data, trans('profile.updated'));
    }
}
