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

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function revokeCurrentToken(User $user): bool
    {
        $tokenId = $user->currentAccessToken()?->id;

        if ($tokenId) {
            return (bool) $user->tokens()->where('id', $tokenId)->delete();
        }

        return false;
    }

    public function updatePassword(User $user, string $hashedPassword): bool
    {
        return $user->update(['password' => $hashedPassword]);
    }

    public function revokeAllTokens(User $user): int
    {
        return $user->tokens()->delete();
    }

    public function revokeAllSessions(User $user): int
    {
        return DB::table('sessions')->where('user_id', $user->getKey())->delete();
    }
}
