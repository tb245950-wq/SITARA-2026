<?php

use App\Foundation\Admin\ActiveInternalAccount;
use App\Http\Middleware\RequireCsrfToken;
use App\Http\Middleware\VerifySessionPassword;
use App\Security\Audit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        if ($trustedProxies !== []) {
            $middleware->trustProxies(
                at: $trustedProxies,
                headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO,
            );
        }
        $middleware->statefulApi();
        $middleware->redirectGuestsTo('/login');
        $middleware->web(replace: [PreventRequestForgery::class => RequireCsrfToken::class]);
        $middleware->web(append: [VerifySessionPassword::class, ActiveInternalAccount::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response) {
            if (! request()->is('api/*') || $response->getStatusCode() < 400) {
                return $response;
            }
            $status = $response->getStatusCode();
            if (in_array($status, [401, 403], true)) {
                Audit::record('access_denied', request()->user()?->id);
            }

            return response()->json([
                'error' => [
                    'status' => $status,
                    'message' => Response::$statusTexts[$status] ?? 'Request failed',
                ],
            ], $status, $response->headers->all());
        });
    })->create();
