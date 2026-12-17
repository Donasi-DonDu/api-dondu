<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\UpdateBankAccountRequest;
use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\BankAccountResource;
use App\Http\Resources\ProfileResource;
use App\Http\Resources\ProfileSessionResource;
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

    public function updateBankAccount(UpdateBankAccountRequest $request): JsonResponse
    {
        $application = $this->profileService->updateBankAccount($request->user(), $request->validated());
        $data = ['bank_account' => (new BankAccountResource($application))->resolve()];

        return ResponseHelper::success($data, trans('profile.bank_account_updated'));
    }

    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        $this->profileService->deleteAccount($request->user());

        return ResponseHelper::success(null, trans('profile.deleted'));
    }

    public function showNotificationPreferences(Request $request): JsonResponse
    {
        $preferences = $this->profileService->getNotificationPreferences($request->user());

        return ResponseHelper::success($preferences, trans('profile.preferences_retrieved'));
    }

    public function updateNotificationPreferences(UpdateNotificationPreferencesRequest $request): JsonResponse
    {
        $preferences = $this->profileService->updateNotificationPreferences($request->user(), $request->validated());

        return ResponseHelper::success($preferences, trans('profile.preferences_updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->profileService->updatePassword($request->user(), (string) $request->validated('password'));

        return ResponseHelper::success(null, trans('profile.password_updated'));
    }

    public function sessions(Request $request): JsonResponse
    {
        $tokenId = $request->user()->currentAccessToken()?->getKey();
        $sessions = $this->profileService->getSessions($request->user(), $tokenId === null ? null : (int) $tokenId);

        return ResponseHelper::success(ProfileSessionResource::collection($sessions), trans('profile.sessions_retrieved'));
    }

    public function deleteSession(Request $request, int $id): JsonResponse
    {
        $this->profileService->deleteSession($request->user(), $id);

        return ResponseHelper::success(null, trans('profile.session_deleted'));
    }
}
