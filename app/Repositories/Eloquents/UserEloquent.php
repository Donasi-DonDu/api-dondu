<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\DB;

class UserEloquent implements UserInterface
{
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

    public function createToken(User $user, string $name): string
    {
        return $user->createToken($name)->plainTextToken;
    }
}
