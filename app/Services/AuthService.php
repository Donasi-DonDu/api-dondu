<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function issueTokenPair(User $user, ?string $deviceName = null, ?string $sessionId = null): array
    {
        $deviceName = trim((string) ($deviceName ?: request()->userAgent())) ?: 'Unknown device';
        $deviceName = substr($deviceName, 0, 255);
        $sessionId ??= (string) Str::uuid();
        $accessTtl = max(1, (int) config('sanctum.access_token_ttl', 60));
        $refreshTtl = max(1, (int) config('sanctum.refresh_token_ttl', 20160));

        $accessExpiresAt = now()->addMinutes($accessTtl);
        $refreshExpiresAt = now()->addMinutes($refreshTtl);

        $accessToken = $this->userRepo->createToken(
            $user,
            $deviceName,
            $accessExpiresAt,
            ['access'],
            $sessionId,
        );

        $refreshToken = $this->userRepo->createToken(
            $user,
            $deviceName.'_refresh',
            $refreshExpiresAt,
            ['refresh'],
            $sessionId,
        );

        return [
            'token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_at' => (string) $accessExpiresAt->toISOString(),
            'refresh_token' => $refreshToken,
            'refresh_expires_at' => (string) $refreshExpiresAt->toISOString(),
        ];
    }

    public function refreshToken(string $plainRefreshToken): array
    {
        $token = $this->userRepo->findPersonalAccessToken($plainRefreshToken);

        if (
            ! $token
            || ! $token->can('refresh')
            || $token->can('access')
            || $token->expires_at === null
            || ! $token->expires_at->isFuture()
        ) {
            throw new AuthenticationException(trans('auth.refresh_invalid'));
        }

        $user = $token->tokenable;

        if (! $user instanceof User || ! $user->isActive()) {
            throw new AuthenticationException(trans('auth.refresh_invalid'));
        }

        return $this->transactionManager->run(function () use ($token, $user): array {
            $deleted = $this->userRepo->deletePersonalAccessToken($token);

            if (! $deleted) {
                throw new AuthenticationException(trans('auth.refresh_invalid'));
            }

            $deviceName = str_ends_with($token->name, '_refresh') ? substr($token->name, 0, -8) : $token->name;

            return $this->issueTokenPair($user, $deviceName, $token->session_id);
        });
    }
}
