<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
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
            }

            $profileData = array_diff_key($validated, array_flip(['current_password', 'new_password']));

            return $profileData !== []
                ? $this->userRepo->updateProfile($user, $profileData)
                : $user->refresh();
        });
    }
}
