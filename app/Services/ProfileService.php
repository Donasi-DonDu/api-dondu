<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;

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
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function getProfile(User $user): User
    {
        return $user;
    }

    public function updateProfile(User $user, array $validated): User
    {
        return $this->transactionManager->run(function () use ($user, $validated): User {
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
