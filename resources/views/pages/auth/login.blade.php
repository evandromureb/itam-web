<?php

use App\Models\User;
use App\Support\LoginOtp;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(LoginOtp $loginOtp): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited();

        if (! Auth::validate(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $user */
        $user = Auth::getLastAttempted();

        if ($loginOtp->isEnabled() || ! $user->hasVerifiedEmail()) {
            $loginOtp->start($user, $this->remember);

            $this->redirectRoute('login.otp', navigate: true);

            return;
        }

        Auth::login($user, $this->remember);
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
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

	<flux:text class="text-center">
		{{ __("Don't have an account?") }}
		<flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
	</flux:text>
</div>
