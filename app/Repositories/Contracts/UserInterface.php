<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use DateTimeInterface;

interface UserInterface
{
    public function create(array $data): User;

    public function findById(int $id): ?User;

    public function findByIdForUpdate(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function findByGoogleId(string $googleId): ?User;

    public function linkGoogleAccount(User $user, string $googleId): User;

    public function revokeCurrentToken(User $user): bool;

    public function updatePassword(User $user, string $hashedPassword): bool;

    public function updateProfile(User $user, array $data): User;

    public function updateFundraiserStatus(User $user, string $status): User;

    public function revokeAllTokens(User $user): int;

    public function revokeAllSessions(User $user): int;

    public function createToken(User $user, string $name, ?DateTimeInterface $expiresAt = null): string;

    public function updateNotificationPreferences(User $user, array $preferences): User;
}
