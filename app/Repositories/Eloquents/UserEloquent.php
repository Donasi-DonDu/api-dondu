<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

class UserEloquent implements UserInterface
{
    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    public function findByIdForUpdate(int $id): ?User
    {
        return User::where('id', $id)->lockForUpdate()->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function findByGoogleId(string $googleId): ?User
    {
        return User::where('google_id', $googleId)->first();
    }

    public function linkGoogleAccount(User $user, string $googleId): User
    {
        $user->update(['google_id' => $googleId]);

        return $user->refresh();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * @param  User  $user
     */
    public function revokeCurrentToken($user): bool
    {
        $tokenId = $user->currentAccessToken()?->id;

        if ($tokenId) {
            return (bool) $user->tokens()->where('id', $tokenId)->delete();
        }

        return false;
    }

    /**
     * @param  User  $user
     */
    public function updatePassword($user, string $hashedPassword): bool
    {
        return $user->update(['password' => $hashedPassword]);
    }

    public function updateProfile(User $user, array $data): User
    {
        // Only allow specific profile fields to be updated (defensive: protects against mass assignment)
        // Email changes require OTP verification via separate flow
        $allowedFields = ['name', 'phone', 'address', 'avatar'];
        $user->update(array_intersect_key($data, array_flip($allowedFields)));

        return $user->refresh();
    }

    public function updateFundraiserStatus(User $user, string $status): User
    {
        $user->update(['fundraiser_status' => $status]);

        return $user->refresh();
    }

    /**
     * @param  User  $user
     */
    public function revokeAllTokens($user): int
    {
        return $user->tokens()->delete();
    }

    /**
     * @param  User  $user
     */
    public function revokeAllSessions($user): int
    {
        return DB::table('sessions')->where('user_id', $user->getKey())->delete();
    }

    public function createToken(User $user, string $name, ?DateTimeInterface $expiresAt = null): string
    {
        return $user->createToken($name, ['*'], $expiresAt)->plainTextToken;
    }

    public function updateNotificationPreferences(User $user, array $preferences): User
    {
        $user->update(['notification_preferences' => $preferences]);

        return $user->refresh();
    }
}
