<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(private readonly UserInterface $userRepo) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = new ProfileResource($user);

        return ResponseHelper::success($data, trans('profile.retrieved'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! empty($validated['new_password'])) {
            $this->userRepo->updatePassword($user, Hash::make($validated['new_password']));
        }

        $profileData = array_diff_key($validated, array_flip(['current_password', 'new_password']));
        $updatedUser = $profileData !== []
            ? $this->userRepo->updateProfile($user, $profileData)
            : $user->refresh();

        $data = new ProfileResource($updatedUser);

        return ResponseHelper::success($data, trans('profile.updated'));
    }
}
