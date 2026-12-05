<?php

use App\Core\AuthRbac\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'active_user' => EnsureUserIsActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() !== Response::HTTP_FORBIDDEN) {
                return $response;
            }

            if ($request->expectsJson() && ! $request->inertia()) {
                return $response;
            }

            if (! array_key_exists('auth', Inertia::getShared())) {
                $inertiaMiddleware = app(HandleInertiaRequests::class);
                Inertia::version(fn (): ?string => $inertiaMiddleware->version($request));
                Inertia::share($inertiaMiddleware->share($request));
            }

            $rawMessage = $exception->getMessage();
            $isGenericAuthMessage = in_array(trim($rawMessage), ['', 'Forbidden'], true)
                || str_contains($rawMessage, 'User does not have')
                || str_contains($rawMessage, 'User is not logged in')
                || str_contains($rawMessage, 'This action is unauthorized')
                || str_contains($rawMessage, 'must use Spatie\\Permission\\Traits\\HasRoles');

            $message = $isGenericAuthMessage
                ? 'Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.'
                : $rawMessage;

            return Inertia::render('Auth/Forbidden', [
                'status' => Response::HTTP_FORBIDDEN,
                'message' => $message,
            ])
                ->toResponse($request)
                ->setStatusCode(Response::HTTP_FORBIDDEN);
        });
    })->create();
