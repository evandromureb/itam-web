<?php

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $email = '';

    public string $status = '';

    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $throttleKey = 'forgot-password:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('passwords.throttled'),
            ]);
        }

        RateLimiter::hit($throttleKey);

        Password::sendResetLink($this->only('email'));

        $this->status = __('If an account with this email exists, a password reset link has been sent.');
    }
};
?>

<div class="flex flex-col gap-6">
	@if ($status)
		<flux:callout variant="success" icon="envelope" :heading="$status" role="status" />
	@endif

	<form wire:submit="sendPasswordResetLink" class="flex flex-col gap-6">
		<flux:input
			wire:model="email"
			:label="__('Email address')"
			type="email"
			required
			autofocus
			autocomplete="email"
			placeholder="email@example.com"
		/>

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Email password reset link') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		{{ __('Or, return to') }}
		<flux:link :href="route('login')" wire:navigate>{{ __('log in') }}</flux:link>
	</flux:text>
</div>
