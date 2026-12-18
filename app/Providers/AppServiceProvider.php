<?php

namespace App\Providers;

use App\Http\Middleware\EnsureEmailIsConfirmed;
use App\Support\FailClosedUncompromisedVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend(
            UncompromisedVerifier::class,
            fn (UncompromisedVerifier $verifier, Application $app): UncompromisedVerifier => $app->make(FailClosedUncompromisedVerifier::class),
        );
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureLivewire();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        URL::forceHttps(app()->isProduction());

        Password::defaults(fn (): Password => Password::min(10)
            ->max(64)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised(),
        );
    }

    protected function configureLivewire(): void
    {
        Livewire::addPersistentMiddleware([
            AuthenticateSession::class,
            EnsureEmailIsConfirmed::class,
            RequirePassword::class,
        ]);
    }
}
