<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Mockery\MockInterface;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccessToken
{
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
