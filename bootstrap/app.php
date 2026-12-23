<?php

use App\Helpers\ResponseHelper;
use App\Http\Middleware\EnsureAccessToken;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureApprovedFundraiser;
use App\Http\Middleware\VerifyCallbackToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        $middleware->trustProxies(
            at: $trustedProxies !== [] ? $trustedProxies : null,
        );

        $middleware->redirectGuestsTo(fn (): ?string => null);

        $middleware->alias([
            'access.token' => EnsureAccessToken::class,
            'admin' => EnsureAdmin::class,
            'fundraiser' => EnsureApprovedFundraiser::class,
            'account.active' => EnsureAccountActive::class,
            'callback.token' => VerifyCallbackToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            if ($e instanceof HttpResponseException) {
                return $e->getResponse();
            }

            if ($e instanceof ValidationException) {
                return ResponseHelper::errorResponse(
                    null,
                    $e->getMessage(),
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    $e->errors(),
                );
            }

            if ($e instanceof AuthenticationException) {
                return ResponseHelper::errorResponse(
                    null,
                    $e->getMessage() !== '' ? $e->getMessage() : trans('auth.unauthenticated'),
                    Response::HTTP_UNAUTHORIZED,
                );
            }

            if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                return ResponseHelper::errorResponse(
                    null,
                    $e->getMessage() !== '' ? $e->getMessage() : 'Forbidden.',
                    Response::HTTP_FORBIDDEN,
                );
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return ResponseHelper::errorResponse(
                    null,
                    'Resource not found.',
                    Response::HTTP_NOT_FOUND,
                );
            }

            if ($e instanceof HttpExceptionInterface) {
                $statusCode = $e->getStatusCode();
                $message = $e->getMessage() !== '' ? $e->getMessage() : (Response::$statusTexts[$statusCode] ?? 'Request error.');

                return ResponseHelper::errorResponse(null, $message, $statusCode);
            }

            return ResponseHelper::errorResponse(
                null,
                'Internal server error.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        });
    })->create();
