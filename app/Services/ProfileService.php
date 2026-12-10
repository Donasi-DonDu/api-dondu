<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
    /** @var array<string, bool> */
    private const DEFAULT_NOTIFICATION_PREFERENCES = [
        // Pengajuan Penggalang Dana
        'fundraiser_status_changes' => true,
        'fundraiser_revision_requests' => true,
        'fundraiser_reminders' => true,
        // Aktivitas Donasi
        'money_donation_status' => true,
        'item_donation_status' => true,
        'campaign_updates' => true,
        'saved_campaign_reminders' => true,
        // Akun & Keamanan
        'login_activity' => true,
        'account_data_changes' => true,
        'bank_account_changes' => true,
    ];

    /** @return array<string, bool> */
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

    /**
     * @param  array<string, mixed>  $validated
     */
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

    /**
     * @return array<string, bool>
     */
    public function getNotificationPreferences(User $user): array
    {
        $stored = $user->notification_preferences ?? [];

        return array_merge(self::DEFAULT_NOTIFICATION_PREFERENCES, array_intersect_key($stored, array_flip($this->notificationKeys())));
    }

    /**
     * @param  array<string, bool>  $validated
     * @return array<string, bool>
     */
    public function updateNotificationPreferences(User $user, array $validated): array
    {
        return $this->transactionManager->run(function () use ($user, $validated): array {
            $current = $this->getNotificationPreferences($user);
            $merged = array_merge($current, array_intersect_key($validated, array_flip($this->notificationKeys())));
            $this->userRepo->updateNotificationPreferences($user, $merged);

            return $this->getNotificationPreferences($user->refresh());
        });
    }
}
