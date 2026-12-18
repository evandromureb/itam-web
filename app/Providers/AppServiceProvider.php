<?php

namespace App\Providers;

use App\Http\Middleware\EnsureEmailIsConfirmed;
use App\Models\SystemSetting;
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

        Password::defaults(function (): Password {
            $settings = SystemSetting::currentOrNull();
            $rule = Password::min($settings->password_min_length ?? 10)
                ->max(64)
                ->letters()
                ->mixedCase()
                ->numbers();

            if ($settings->password_require_symbols ?? true) {
                $rule->symbols();
            }

            if ($settings->password_check_uncompromised ?? true) {
                $rule->uncompromised();
            }

            return $rule;
        });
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
