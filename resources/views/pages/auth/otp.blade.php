<?php

use App\Models\User;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\LoginOtp;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    /** Wrong codes allowed per user (progressive block). */
    public const int VERIFY_MAX_ATTEMPTS = 5;

    public const int VERIFY_DECAY_SECONDS = 300;

    /** Wrong codes allowed per IP, for any user. */
    public const int VERIFY_IP_MAX_ATTEMPTS = 20;

    public const int VERIFY_IP_DECAY_SECONDS = 900;

    /** Minimum interval between two code requests. */
    public const int RESEND_INTERVAL_SECONDS = 60;

    /** Code requests allowed per user within the resend window. */
    public const int RESEND_MAX_ATTEMPTS = 5;

    /** Code requests allowed per IP within the resend window. */
    public const int RESEND_IP_MAX_ATTEMPTS = 15;

    public const int RESEND_DECAY_SECONDS = 3600;

    public string $code = '';

    public string $status = '';

    #[Locked]
    public int $length = 6;

    public function mount(LoginOtp $loginOtp): void
    {
        if (! $loginOtp->pendingUser() instanceof User) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $this->length = $loginOtp->length();
    }

    public function verify(LoginOtp $loginOtp, AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        $this->validate([
            'code' => ['required', 'string', 'digits:'.$loginOtp->length()],
        ]);

        $user = $this->pendingUserOrRedirect($loginOtp);

        if (! $user instanceof User) {
            return;
        }

        $limits = $this->verifyLimits($user);

        $rateLimiter->ensureIsNotRateLimited('code', ...$limits);

        if (! $loginOtp->verify($user, $this->code)) {
            $rateLimiter->hit(...$limits);

            $securityLog->warning('auth.otp.failed', ['user_id' => $user->getKey(), 'purpose' => 'login']);

            $this->reset('code');

            throw ValidationException::withMessages([
                'code' => __('The provided code is invalid or has expired.'),
            ]);
        }

        $rateLimiter->clear($limits[0]);

        $remember = $loginOtp->shouldRemember();
        $loginOtp->clear();

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));

            $securityLog->info('auth.email.verified', ['user_id' => $user->getKey()]);
        }

        Auth::login($user, $remember);
        Session::regenerate();

        $securityLog->info('auth.login.succeeded', ['method' => 'otp']);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    public function resend(LoginOtp $loginOtp, AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        $user = $this->pendingUserOrRedirect($loginOtp);

        if (! $user instanceof User) {
            return;
        }

        $limits = $this->resendLimits($user);

        $rateLimiter->ensureIsNotRateLimited('code', ...$limits);
        $rateLimiter->hit(...$limits);

        $loginOtp->send($user);

        $securityLog->info('auth.otp.resent', ['user_id' => $user->getKey(), 'purpose' => 'login']);

        $this->reset('code');
        $this->resetErrorBag();
        $this->status = __('A new code has been sent to your email.');
    }

    /**
     * @return array{0: AuthLimit, 1: AuthLimit}
     */
    private function verifyLimits(User $user): array
    {
        return [
            new AuthLimit('login-otp', (string) $user->getKey(), self::VERIFY_MAX_ATTEMPTS, self::VERIFY_DECAY_SECONDS, progressive: true),
            new AuthLimit('login-otp-ip', (string) request()->ip(), self::VERIFY_IP_MAX_ATTEMPTS, self::VERIFY_IP_DECAY_SECONDS),
        ];
    }

    /**
     * @return array<int, AuthLimit>
     */
    private function resendLimits(User $user): array
    {
        return [
            new AuthLimit('login-otp-resend-interval', (string) $user->getKey(), 1, self::RESEND_INTERVAL_SECONDS, message: 'Please wait :time before requesting a new code.'),
            new AuthLimit('login-otp-resend', (string) $user->getKey(), self::RESEND_MAX_ATTEMPTS, self::RESEND_DECAY_SECONDS),
            new AuthLimit('login-otp-resend-ip', (string) request()->ip(), self::RESEND_IP_MAX_ATTEMPTS, self::RESEND_DECAY_SECONDS),
        ];
    }

    private function pendingUserOrRedirect(LoginOtp $loginOtp): ?User
    {
        $user = $loginOtp->pendingUser();

        if (! $user instanceof User) {
            $this->redirectRoute('login', navigate: true);
        }

        return $user;
    }
};
?>

<div class="flex flex-col gap-6">
	@if ($status)
		<flux:callout variant="success" icon="check-circle" :heading="$status" role="status" />
	@endif

	<form wire:submit="verify" class="flex flex-col items-center gap-6">
		<flux:otp
			wire:model="code"
			:length="$length"
			:label="__('Verification code')"
			label:sr-only
			autocomplete="one-time-code"
			class="mx-auto"
		/>

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Confirm') }}
		</flux:button>
	</form>

	<div class="flex flex-col items-center gap-2 text-sm">
		<flux:button variant="ghost" size="sm" wire:click="resend">
			{{ __('Resend code') }}
		</flux:button>

		<flux:link :href="route('login')" wire:navigate>{{ __('Back to login') }}</flux:link>
	</div>
</div>
