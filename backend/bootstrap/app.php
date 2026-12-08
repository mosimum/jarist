<?php

use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->api(prepend: [
            App\Http\Middleware\RequestId::class,
            ForceJsonResponse::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'org' => App\Http\Middleware\ResolveOrganization::class,
            'project' => App\Http\Middleware\ResolveProject::class,
            'idempotency' => App\Http\Middleware\IdempotencyKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->render(function (ValidationException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => collect($e->errors())->map(fn ($messages, $field) => [
                    'field' => $field,
                    'code' => 'validation_error',
                    'message' => $messages[0] ?? 'مقدار وارد شده معتبر نیست.',
                ])->values()->all(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [[
                    'field' => null,
                    'code' => 'unauthenticated',
                    'message' => 'برای ادامه باید وارد حساب شوید.',
                ]],
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [[
                    'field' => null,
                    'code' => 'forbidden',
                    'message' => 'دسترسی به این بخش برای شما مجاز نیست.',
                ]],
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [[
                    'field' => null,
                    'code' => 'not_found',
                    'message' => 'مورد درخواستی پیدا نشد.',
                ]],
            ], 404);
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isApi) {
            if (! $isApi($request)) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            if ($status < 500) {
                return null;
            }

            $requestId = $request->attributes->get('request_id');

            if (config('app.debug')) {
                return response()->json([
                    'data' => null,
                    'meta' => ['request_id' => $requestId],
                    'errors' => [[
                        'field' => null,
                        'code' => 'server_error',
                        'message' => $e->getMessage(),
                        'trace' => collect($e->getTrace())->take(5),
                    ]],
                ], $status);
            }

            report($e);

            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $requestId],
                'errors' => [[
                    'field' => null,
                    'code' => 'server_error',
                    'message' => 'خطای غیرمنتظره‌ای رخ داد. لطفاً دوباره تلاش کنید.',
                ]],
            ], $status);
        });
    })->create();
