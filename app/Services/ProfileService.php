<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\UserInterface;
use App\Repositories\Contracts\WithdrawalInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProfileService
{
    private const DEFAULT_NOTIFICATION_PREFERENCES = [

        'fundraiser_status_changes' => true,
        'fundraiser_revision_requests' => true,
        'fundraiser_reminders' => true,

        'money_donation_status' => true,
        'item_donation_status' => true,
        'campaign_updates' => true,
        'saved_campaign_reminders' => true,

        'login_activity' => true,
        'account_data_changes' => true,
        'bank_account_changes' => true,
    ];

    private function notificationKeys(): array
    {
        return array_keys(self::DEFAULT_NOTIFICATION_PREFERENCES);
    }

    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly FundraiserApplicationInterface $fundraiserApplicationRepo,
        private readonly WithdrawalInterface $withdrawalRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function getProfile(User $user): User
    {
        return $this->userRepo->loadProfile($user);
    }

    public function updateProfile(User $user, array $validated): User
    {
        $updated = $this->transactionManager->run(function () use ($user, $validated): User {
            if (! empty($validated['new_password'])) {
                $this->userRepo->updatePassword($user, Hash::make((string) $validated['new_password']));
                $this->userRepo->revokeAllTokens($user);
                $this->userRepo->revokeAllSessions($user);
            }

            $profileData = array_diff_key($validated, array_flip(['current_password', 'new_password']));

            return $profileData !== []
                ? $this->userRepo->updateProfile($user, $profileData)
                : $user->refresh();
        });

        return $this->userRepo->loadProfile($updated);
    }

    public function updateBankAccount(User $user, array $validated): FundraiserApplication
    {
        return $this->transactionManager->run(function () use ($user, $validated): FundraiserApplication {
            $application = $this->fundraiserApplicationRepo->findApprovedByUserId($user->id);

            if (! $application) {
                throw new AccessDeniedHttpException(trans('profile.bank_account_forbidden'));
            }

            if ($this->withdrawalRepo->hasPendingForUser($user->id)) {
                throw ValidationException::withMessages([
                    'bank_account' => [trans('profile.bank_account_pending_withdrawal')],
                ]);
            }

            return $this->fundraiserApplicationRepo->update($application, [
                'bank_name' => $validated['bank_name'],
                'bank_account_number' => $validated['bank_account_number'],
                'bank_account_holder' => $validated['bank_account_holder'],
                'bank_account_name' => $validated['bank_account_holder'],
            ]);
        });
    }

    public function deleteAccount(User $user): void
    {
        $this->transactionManager->run(function () use ($user): void {
            if ($this->campaignRepo->hasOpenCampaignsForUser($user->id)) {
                throw ValidationException::withMessages([
                    'account' => [trans('profile.delete_blocked_campaign')],
                ]);
            }

            if ($this->withdrawalRepo->hasPendingForUser($user->id)) {
                throw ValidationException::withMessages([
                    'account' => [trans('profile.delete_blocked_withdrawal')],
                ]);
            }

            $this->itemDonationRepo->deactivateAvailableByUserId($user->id);
            $this->userRepo->revokeAllTokens($user);
            $this->userRepo->softDelete($user);
        });

        $this->cacheManager->forget(ItemDonationService::FILTER_METADATA_CACHE_KEY);
    }

    /** @return array<int, array{id: int, device_name: string, created_at: ?string, last_used_at: ?string, is_current: bool, token_type: string}> */
    public function getSessions(User $user, ?int $currentTokenId): array
    {
        $sessions = [];

        foreach ($this->userRepo->getActiveTokens($user) as $token) {
            $key = $token->session_id !== null ? 'session:'.$token->session_id : 'token:'.$token->getKey();
            $isRefresh = $token->can('refresh') && ! $token->can('access');
            $session = $sessions[$key] ?? [
                'id' => (int) $token->getKey(),
                'device_name' => $this->deviceName($token->name, $isRefresh),
                'created_at' => $token->created_at?->toISOString(),
                'last_used_at' => null,
                'is_current' => false,
                'token_type' => $isRefresh ? 'refresh' : 'access',
            ];

            if (! $isRefresh) {
                $session['id'] = (int) $token->getKey();
                $session['device_name'] = $this->deviceName($token->name, false);
                $session['token_type'] = 'access';
            }

            if ($token->last_used_at !== null && ($session['last_used_at'] === null || $token->last_used_at->greaterThan($session['last_used_at']))) {
                $session['last_used_at'] = $token->last_used_at->toISOString();
            }

            if ($currentTokenId !== null && (int) $token->getKey() === $currentTokenId) {
                $session['is_current'] = true;
            }

            $sessions[$key] = $session;
        }

        return array_values($sessions);
    }

    public function deleteSession(User $user, int $sessionId): void
    {
        if (! $this->userRepo->deleteTokenSession($user, $sessionId)) {
            throw new NotFoundHttpException(trans('profile.session_not_found'));
        }
    }

    private function deviceName(string $name, bool $isRefresh): string
    {
        if ($name === 'auth_token' || $name === 'auth_token_refresh' || $name === '') {
            return 'Unknown device';
        }

        return $isRefresh && str_ends_with($name, '_refresh') ? substr($name, 0, -8) : $name;
    }

    public function getNotificationPreferences(User $user): array
    {
        $stored = $user->notification_preferences ?? [];

        return array_merge(self::DEFAULT_NOTIFICATION_PREFERENCES, array_intersect_key($stored, array_flip($this->notificationKeys())));
    }

    public function updateNotificationPreferences(User $user, array $validated): array
    {
        return $this->transactionManager->run(function () use ($user, $validated): array {
            $current = $this->getNotificationPreferences($user);
            $merged = array_merge($current, array_intersect_key($validated, array_flip($this->notificationKeys())));
            $this->userRepo->updateNotificationPreferences($user, $merged);

            return $this->getNotificationPreferences($user->refresh());
        });
    }

    public function updatePassword(User $user, string $newPassword): void
    {
        $this->transactionManager->run(function () use ($user, $newPassword): void {
            $this->userRepo->updatePassword($user, Hash::make((string) $newPassword));
            $this->userRepo->revokeAllTokens($user);
            $this->userRepo->revokeAllSessions($user);
        });
    }
}
