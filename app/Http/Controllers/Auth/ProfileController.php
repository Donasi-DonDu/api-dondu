<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function __construct(private readonly UserInterface $userRepo) {}

    public function show(): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $data = new ProfileResource($user);

        return ResponseHelper::success($data, trans('profile.retrieved'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $updatedUser = $this->userRepo->updateProfile($user, $request->validated());
        $data = new ProfileResource($updatedUser);

        return ResponseHelper::success($data, trans('profile.updated'));
    }
}
