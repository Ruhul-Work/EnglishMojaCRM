<?php

use App\Http\Middleware\EnsureHasAnyPermission;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

// putenv() is process-wide. On thread-safe Apache (WAMP/Windows), parallel AJAX
// requests then sometimes see an empty .env (missing APP_KEY → 500). Keep env
// values in the per-request $_ENV/$_SERVER only.
Env::disablePutenv();

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        $middleware->appendToGroup('web', EnsureUserIsActive::class);
        $middleware->alias(['perm' => EnsureHasAnyPermission::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// The web root is the folder above /core (cPanel public_html layout).
$app->usePublicPath(dirname(__DIR__, 2));

return $app;
