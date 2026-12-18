<?php

use App\Models\User;
use App\Support\LoginOtp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $email_confirmation = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $accept_terms = false;

    public bool $accept_privacy = false;

    public function register(LoginOtp $loginOtp): void
    {
        $throttleKey = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'confirmed', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'accept_terms' => ['accepted'],
            'accept_privacy' => ['accepted'],
        ]);

        RateLimiter::hit($throttleKey, 3600);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        event(new Registered($user));

        $loginOtp->start($user, false);

        $this->redirectRoute('login.otp', navigate: true);
    }
};
?>

<div class="flex flex-col gap-6">
	<form wire:submit="register" class="flex flex-col gap-6">
		<flux:input
			wire:model="name"
			:label="__('Name')"
			type="text"
			required
			autofocus
			autocomplete="name"
			:placeholder="__('Full name')"
		/>

		<flux:input
			wire:model="email"
			:label="__('Email address')"
			type="email"
			required
			autocomplete="email"
			placeholder="email@example.com"
		/>

		<flux:input
			wire:model="email_confirmation"
			:label="__('Confirm email address')"
			type="email"
			required
			autocomplete="email"
			placeholder="email@example.com"
		/>

		<flux:input
			wire:model="password"
			:label="__('Password')"
			type="password"
			required
			autocomplete="new-password"
			:placeholder="__('Password')"
			viewable
		/>

		<flux:input
			wire:model="password_confirmation"
			:label="__('Confirm Password')"
			type="password"
			required
			autocomplete="new-password"
			:placeholder="__('Confirm Password')"
			viewable
		/>

		<div class="flex flex-col gap-3">
			<flux:checkbox wire:model="accept_terms" :label="__('I accept the Terms of Use')" />
			<flux:checkbox wire:model="accept_privacy" :label="__('I accept the Privacy Policy')" />
		</div>

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Create account') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		{{ __('Already have an account?') }}
		<flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
	</flux:text>
</div>
