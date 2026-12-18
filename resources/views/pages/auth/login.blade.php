<?php

use App\Models\SystemSetting;
use App\Models\User;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\LoginOtp;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public const int IP_MAX_ATTEMPTS = 20;

    public const int IP_DECAY_SECONDS = 600;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(LoginOtp $loginOtp, AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $rateLimiter->ensureIsNotRateLimited('email', $this->accountLimit(), $this->ipLimit());

        if (! Auth::validate(['email' => $this->email, 'password' => $this->password])) {
            $rateLimiter->hit($this->accountLimit(), $this->ipLimit());

            $securityLog->warning('auth.login.failed', ['email' => Str::lower($this->email)]);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $rateLimiter->clear($this->accountLimit());

        /** @var User $user */
        $user = Auth::getLastAttempted();

        if ($user->isLocked()) {
            $securityLog->warning('auth.login.locked', ['user_id' => $user->getKey()]);

            throw ValidationException::withMessages([
                'email' => __('This account is locked. Please contact the administrator.'),
            ]);
        }

        if ($loginOtp->isRequiredFor($user)) {
            $loginOtp->start($user, $this->remember);

            $securityLog->info('auth.login.otp_challenge_sent', ['user_id' => $user->getKey()]);

            $this->redirectRoute('login.otp', navigate: true);

            return;
        }

        Auth::login($user, $this->remember);
        Session::regenerate();

        $securityLog->info('auth.login.succeeded', ['method' => 'password']);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    private function accountLimit(): AuthLimit
    {
        $settings = SystemSetting::current();

        return new AuthLimit('login', $this->email.'|'.request()->ip(), $settings->auth_max_attempts, $settings->auth_lockout_seconds, progressive: $settings->auth_progressive_lockout);
    }

    private function ipLimit(): AuthLimit
    {
        return new AuthLimit('login-ip', (string) request()->ip(), self::IP_MAX_ATTEMPTS, self::IP_DECAY_SECONDS);
    }
};
?>

<div class="flex flex-col gap-6">
	<form wire:submit="login" class="flex flex-col gap-6">
		<flux:input
			wire:model="email"
			:label="__('Email address')"
			type="email"
			required
			autofocus
			autocomplete="email"
			placeholder="email@example.com"
		/>

		<div class="relative">
			<flux:input
				wire:model="password"
				:label="__('Password')"
				type="password"
				required
				autocomplete="current-password"
				:placeholder="__('Password')"
				viewable
			/>

			<flux:link class="absolute end-0 top-0 text-sm" :href="route('password.request')" wire:navigate>
				{{ __('Forgot your password?') }}
			</flux:link>
		</div>

		<flux:checkbox wire:model="remember" :label="__('Remember me')" />

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Log in') }}
		</flux:button>
	</form>

	@if (\App\Models\SystemSetting::current()->allow_registration)
		<flux:text class="text-center">
			{{ __("Don't have an account?") }}
			<flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
		</flux:text>
	@endif
</div>
