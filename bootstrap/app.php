<?php

use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\BusinessConflict;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignCorrelationId::class);
        $middleware->alias(['idempotent' => HandleIdempotencyKey::class]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (BusinessConflict $exception, Request $request): Response {
            return response()->json([
                'code' => $exception->reason,
                'message' => $exception->getMessage(),
                'correlation_id' => $request->attributes->get(AssignCorrelationId::ATTRIBUTE),
                ...$exception->details,
            ], $exception->status, ['Cache-Control' => 'private, no-store']);
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $id = $request->attributes->get(AssignCorrelationId::ATTRIBUTE);

            if (is_string($id)) {
                $response->headers->set(AssignCorrelationId::HEADER, $id);
            }

            return $response;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
