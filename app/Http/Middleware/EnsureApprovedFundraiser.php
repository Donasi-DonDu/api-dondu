<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedFundraiser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return ResponseHelper::error(null, trans('auth.unauthenticated'), Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->isActive()) {
            return ResponseHelper::error(null, trans('auth.account_inactive'), Response::HTTP_FORBIDDEN);
        }

        if (! $user->isFundraiser()) {
            return ResponseHelper::error(null, trans('auth.forbidden_fundraiser'), Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
