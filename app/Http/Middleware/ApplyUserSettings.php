<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserSettings
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            config([
                'dashboard.config.layout_boxed' => (bool) $user->setting('layout_boxed'),
                'dashboard.config.content_centralizer' => (bool) $user->setting('content_centralizer'),
            ]);

            app()->setLocale((string) $user->setting('locale'));
        }

        return $next($request);
    }
}
