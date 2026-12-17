<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Sanctum\PersonalAccessToken;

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

    /** @return Collection<int, PersonalAccessToken> */
    public function getActiveTokens(User $user): Collection;

    public function deleteTokenSession(User $user, int $tokenId): bool;

    public function createToken(User $user, string $name, ?DateTimeInterface $expiresAt = null, array $abilities = ['*'], ?string $sessionId = null): string;

    public function findPersonalAccessToken(string $plainTextToken): ?PersonalAccessToken;

    public function deletePersonalAccessToken(PersonalAccessToken $token): bool;

    public function revokeTokenByPlainText(User $user, string $plainTextToken): bool;

    public function updateNotificationPreferences(User $user, array $preferences): User;

    public function loadProfile(User $user): User;

    public function softDelete(User $user): bool;
}
