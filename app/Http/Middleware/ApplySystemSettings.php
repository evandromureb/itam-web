<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class ApplySystemSettings
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $settings = SystemSetting::currentOrNull();

        if ($settings instanceof SystemSetting) {
            config([
                'app.name' => $settings->app_name,
                'app.locale' => $settings->locale,
                'session.lifetime' => $settings->session_lifetime_minutes,
                'auth.password_timeout' => $settings->password_confirm_timeout_minutes * 60,
                'dashboard.config.layout_boxed' => $settings->layout_boxed,
                'dashboard.config.content_centralizer' => $settings->content_centralizer,
                'dashboard.config.pwa_mode' => $settings->pwa_mode,
            ]);

            app()->setLocale($settings->locale);

            Http::globalOptions(['timeout' => $settings->external_request_timeout_seconds]);
        }

        return $next($request);
    }
}
