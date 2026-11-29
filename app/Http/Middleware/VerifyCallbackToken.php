<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCallbackToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = config('services.payment_gateway.callback_token');
        $providedToken = $request->header('X-Callback-Token');

        if (
            ! is_string($expectedToken)
            || $expectedToken === ''
            || ! is_string($providedToken)
            || $providedToken === ''
            || ! hash_equals($expectedToken, $providedToken)
        ) {
            return ResponseHelper::errorResponse(
                null,
                trans('money_donation.invalid_callback_token'),
                Response::HTTP_UNAUTHORIZED
            );
        }

        return $next($request);
    }
}
