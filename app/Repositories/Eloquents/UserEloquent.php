<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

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

    public function revokeCurrentToken($user): bool
    {
        $tokenId = $user->currentAccessToken()?->id;

        if ($tokenId) {
            return (bool) $user->tokens()->where('id', $tokenId)->delete();
        }

        return false;
    }

    public function updatePassword($user, string $hashedPassword): bool
    {
        return $user->update(['password' => $hashedPassword]);
    }

    public function updateProfile(User $user, array $data): User
    {

        $allowedFields = ['name', 'phone', 'address', 'avatar'];
        $user->update(array_intersect_key($data, array_flip($allowedFields)));

        return $user->refresh();
    }

    public function updateFundraiserStatus(User $user, string $status): User
    {
        $user->update(['fundraiser_status' => $status]);

        return $user->refresh();
    }

    public function revokeAllTokens($user): int
    {
        return $user->tokens()->delete();
    }

    public function revokeAllSessions($user): int
    {
        return DB::table('sessions')->where('user_id', $user->getKey())->delete();
    }

    /** @return Collection<int, PersonalAccessToken> */
    public function getActiveTokens(User $user): Collection
    {
        return $user->tokens()
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'expires_at', 'session_id', 'created_at', 'last_used_at'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function deleteTokenSession(User $user, int $tokenId): bool
    {
        $token = $user->tokens()->whereKey($tokenId)->first();

        if (! $token) {
            return false;
        }

        if ($token->session_id !== null) {
            return $user->tokens()->where('session_id', $token->session_id)->delete() > 0;
        }

        return (bool) $token->delete();
    }

    public function createToken(User $user, string $name, ?DateTimeInterface $expiresAt = null, array $abilities = ['*'], ?string $sessionId = null): string
    {
        $newToken = $user->createToken($name, $abilities, $expiresAt);

        if ($sessionId !== null) {
            $newToken->accessToken->forceFill(['session_id' => $sessionId])->save();
        }

        return $newToken->plainTextToken;
    }

    public function findPersonalAccessToken(string $plainTextToken): ?PersonalAccessToken
    {
        return PersonalAccessToken::findToken($plainTextToken);
    }

    public function deletePersonalAccessToken(PersonalAccessToken $token): bool
    {
        return (bool) $token->delete();
    }

    public function revokeTokenByPlainText(User $user, string $plainTextToken): bool
    {
        $token = PersonalAccessToken::findToken($plainTextToken);

        if (! $token || $token->tokenable_type !== $user->getMorphClass() || (int) $token->tokenable_id !== (int) $user->getKey()) {
            return false;
        }

        return (bool) $token->delete();
    }

    public function updateNotificationPreferences(User $user, array $preferences): User
    {
        $user->update(['notification_preferences' => $preferences]);

        return $user->refresh();
    }

    public function loadProfile(User $user): User
    {
        return $user->load('approvedFundraiserApplication');
    }

    public function softDelete(User $user): bool
    {
        return (bool) $user->delete();
    }
}
