<?php

use App\Models\User;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    /** Wrong passwords allowed per user (progressive block). */
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 300;

    /** Wrong passwords allowed per IP, for any user. */
    public const int IP_MAX_ATTEMPTS = 20;

    public const int IP_DECAY_SECONDS = 900;

    public string $password = '';

    public function confirmPassword(AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        $this->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $userLimit = new AuthLimit('confirm-password', (string) $user->getKey(), self::MAX_ATTEMPTS, self::DECAY_SECONDS, progressive: true);
        $ipLimit = new AuthLimit('confirm-password-ip', (string) request()->ip(), self::IP_MAX_ATTEMPTS, self::IP_DECAY_SECONDS);

        $rateLimiter->ensureIsNotRateLimited('password', $userLimit, $ipLimit);

        if (! Auth::guard('web')->validate(['email' => $user->email, 'password' => $this->password])) {
            $rateLimiter->hit($userLimit, $ipLimit);

            $securityLog->warning('auth.password.confirmation_failed');

            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $rateLimiter->clear($userLimit);

        $securityLog->info('auth.password.confirmed');

        Session::passwordConfirmed();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
};
?>

<div class="flex flex-col gap-6">
	<form wire:submit="confirmPassword" class="flex flex-col gap-6">
		<flux:input
			wire:model="password"
			:label="__('Password')"
			type="password"
			required
			autofocus
			autocomplete="current-password"
			:placeholder="__('Password')"
			viewable
		/>

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Confirm') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		<flux:link :href="route('dashboard')" wire:navigate>{{ __('Cancel') }}</flux:link>
	</flux:text>
</div>
