<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\EmailConfirmationOtpNotification;
use App\Notifications\LoginOtpNotification;

class LoginOtp
{
    private const string SESSION_KEY = 'auth.otp';

    private const string PURPOSE = 'login';

    public function __construct(private readonly OneTimeCode $oneTimeCode) {}

    public function isEnabled(): bool
    {
        return SystemSetting::currentOrNull()->otp_enabled ?? (bool) config('dashboard.otp.enabled', true);
    }

    public function isRequiredFor(User $user): bool
    {
        return $this->isEnabled()
            || $user->two_factor_enabled
            || ($this->requiresEmailConfirmation() && ! $user->hasVerifiedEmail());
    }

    public function requiresEmailConfirmation(): bool
    {
        return SystemSetting::currentOrNull()->require_email_verification ?? true;
    }

    public function length(): int
    {
        return $this->oneTimeCode->length();
    }

    public function maxAttempts(): int
    {
        return $this->oneTimeCode->maxAttempts();
    }

    public function start(User $user, bool $remember): void
    {
        session()->put(self::SESSION_KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
        ]);

        $this->send($user);
    }

    public function pendingUser(): ?User
    {
        $id = session()->get(self::SESSION_KEY.'.id');

        return is_int($id) || is_string($id)
            ? User::query()->whereKey($id)->where('locked_user', false)->first()
            : null;
    }

    public function shouldRemember(): bool
    {
        return (bool) session()->get(self::SESSION_KEY.'.remember', false);
    }

    public function send(User $user): void
    {
        $code = $this->oneTimeCode->issue($user, self::PURPOSE);
        $expiresInMinutes = $this->oneTimeCode->expiresInMinutes();

        $user->notify($user->hasVerifiedEmail()
            ? new LoginOtpNotification($code, $expiresInMinutes)
            : new EmailConfirmationOtpNotification($code, $expiresInMinutes));
    }

    public function verify(User $user, string $code): bool
    {
        return $this->oneTimeCode->verify($user, self::PURPOSE, $code);
    }

    public function clear(): void
    {
        $user = $this->pendingUser();

        if ($user instanceof User) {
            $this->oneTimeCode->forget($user, self::PURPOSE);
        }

        session()->forget(self::SESSION_KEY);
    }
}
