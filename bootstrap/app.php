<?php

use App\Http\Middleware\ApplySystemSettings;
use App\Http\Middleware\ApplyUserSettings;
use App\Http\Middleware\EnsureEmailIsConfirmed;
use App\Http\Middleware\EnsureFullName;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsNotLocked;
use App\Http\Middleware\TrackUserActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ApplyUserSettings::class,
        ], prepend: [
            ApplySystemSettings::class,
        ]);

        $middleware->alias([
            'full-name' => EnsureFullName::class,
            'email.confirmed' => EnsureEmailIsConfirmed::class,
            'not.locked' => EnsureUserIsNotLocked::class,
            'password.changed' => EnsurePasswordIsChanged::class,
            'track.activity' => TrackUserActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => ! $request->hasHeader('X-Livewire')
                && ($request->is('api/*') || $request->expectsJson()),
        );
    })->create();
