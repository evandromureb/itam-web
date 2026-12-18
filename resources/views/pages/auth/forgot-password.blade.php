<?php

use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    /** Reset link requests allowed per IP. */
    public const int MAX_ATTEMPTS = 5;

    /** Reset link requests allowed per email address, from any IP. */
    public const int EMAIL_MAX_ATTEMPTS = 3;

    public const int DECAY_SECONDS = 900;

    /** Every request takes at least this long, so response time does not reveal whether the email exists. */
    public const int MINIMUM_RESPONSE_MICROSECONDS = 1_000_000;

    public string $email = '';

    public string $status = '';

    public function sendPasswordResetLink(AuthRateLimiter $rateLimiter, SecurityLog $securityLog, Timebox $timebox): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $limits = [
            new AuthLimit('forgot-password', (string) request()->ip(), self::MAX_ATTEMPTS, self::DECAY_SECONDS),
            new AuthLimit('forgot-password-email', $this->email, self::EMAIL_MAX_ATTEMPTS, self::DECAY_SECONDS),
        ];

        $rateLimiter->ensureIsNotRateLimited('email', ...$limits);
        $rateLimiter->hit(...$limits);

        $status = $timebox->call(
            fn (): string => Password::sendResetLink($this->only('email')),
            self::MINIMUM_RESPONSE_MICROSECONDS,
        );

        $securityLog->info('auth.password.reset_link_requested', [
            'email' => Str::lower($this->email),
            'status' => $status,
        ]);

        $this->reset('email');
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
