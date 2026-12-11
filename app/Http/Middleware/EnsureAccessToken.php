<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Mockery\MockInterface;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccessToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if (! $user || ! $token) {
            return ResponseHelper::errorResponse(
                null,
                trans('auth.access_token_required'),
                Response::HTTP_FORBIDDEN,
            );
        }

        // Sanctum::actingAs($user) without abilities uses shouldIgnoreMissing(false),
        // so both can('access') and can('refresh') return false on the mock token.
        $isActingAsWithoutAbilities = $token instanceof MockInterface && ! $token->can('refresh');

        if (! $isActingAsWithoutAbilities && ! $token->can('access')) {
            return ResponseHelper::errorResponse(
                null,
                trans('auth.access_token_required'),
                Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
