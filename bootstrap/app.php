<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->appendToGroup('api', \App\Http\Middleware\ForceJsonResponse::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            return ApiResponse::error('Unauthenticated.', 401);
        });

        $exceptions->render(function (ModelNotFoundException $e, $request) {
            return ApiResponse::error('Not found.', 404);
        });

        $exceptions->render(function (NotFoundHttpException $e, $request) {
            return ApiResponse::error('Not found.', 404);
        });

        $exceptions->render(function (ValidationException $e, $request) {
            $message = $e->getMessage();

            if ($message === '') {
                $firstError = collect($e->errors())->flatten()->first();
                $message = $firstError ?: 'The given data was invalid.';
            }

            return ApiResponse::error($message, 422);
        });
    })->create();
