<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Auth\AuthenticationException;

class AuthService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * Issue a Sanctum access and refresh token pair for the given user.
     *
     * @return array{
     *     token: string,
     *     token_type: string,
     *     expires_at: string,
     *     refresh_token: string,
     *     refresh_expires_at: string,
     * }
     */
    public function issueTokenPair(User $user, string $deviceName = 'auth_token'): array
    {
        $accessTtl = max(1, (int) config('sanctum.access_token_ttl', 60));
        $refreshTtl = max(1, (int) config('sanctum.refresh_token_ttl', 20160));

        $accessExpiresAt = now()->addMinutes($accessTtl);
        $refreshExpiresAt = now()->addMinutes($refreshTtl);

        $accessToken = $this->userRepo->createToken(
            $user,
            $deviceName,
            $accessExpiresAt,
            ['access'],
        );

        $refreshToken = $this->userRepo->createToken(
            $user,
            $deviceName.'_refresh',
            $refreshExpiresAt,
            ['refresh'],
        );

        return [
            'token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_at' => (string) $accessExpiresAt->toISOString(),
            'refresh_token' => $refreshToken,
            'refresh_expires_at' => (string) $refreshExpiresAt->toISOString(),
        ];
    }

    /**
     * Validate a refresh token, rotate it, and issue a new token pair.
     *
     * @return array{
     *     token: string,
     *     token_type: string,
     *     expires_at: string,
     *     refresh_token: string,
     *     refresh_expires_at: string,
     * }
     *
     * @throws AuthenticationException
     */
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

            return $this->issueTokenPair($user);
        });
    }
}
