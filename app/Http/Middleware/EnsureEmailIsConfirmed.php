<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\LoginOtp;
use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks users whose email was not confirmed by OTP: the session is ended and a
 * confirmation code is sent, so the user must enter it on the OTP screen.
 */
class EnsureEmailIsConfirmed
{
    public function __construct(
        private readonly LoginOtp $loginOtp,
        private readonly SecurityLog $securityLog,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->hasVerifiedEmail()) {
            return $next($request);
        }

        $this->securityLog->warning('auth.email.unconfirmed_access_blocked', ['user_id' => $user->getKey()]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->loginOtp->start($user, false);

        return to_route('login.otp');
    }
}
