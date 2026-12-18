<?php

use App\Models\User;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 300;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function updatePassword(AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        /** @var User $user */
        $user = Auth::user();
        $limit = new AuthLimit('change-password', (string) $user->getKey(), self::MAX_ATTEMPTS, self::DECAY_SECONDS, progressive: true);

        $rateLimiter->ensureIsNotRateLimited('current_password', $limit);

        $validated = $this->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Rules\Password::defaults()],
        ]);

        if (! Hash::check($validated['current_password'], $user->getAuthPassword())) {
            $rateLimiter->hit($limit);

            $securityLog->warning('auth.password.change_failed');

            throw ValidationException::withMessages([
                'current_password' => __('auth.password'),
            ]);
        }

        $rateLimiter->clear($limit);

        if ($user->hasUsedPassword($validated['password'])) {
            throw ValidationException::withMessages([
                'password' => __('This password was used recently. Choose a different one.'),
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'force_password_change' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $securityLog->info('auth.password.changed');

        Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();
        Session::flash('status', __('Your password has been changed. Please sign in again with your new password.'));

        $this->redirectRoute('login');
    }
};
?>

<div class="flex flex-col gap-6">

	<form wire:submit="updatePassword" class="flex flex-col gap-6">
		<flux:input
			wire:model="current_password"
			:label="__('Current password')"
			type="password"
			required
			autofocus
			autocomplete="current-password"
			:placeholder="__('Current password')"
			viewable
		/>

		<flux:input
			wire:model="password"
			:label="__('New password')"
			:description:trailing="__('Between 10 and 64 characters, with uppercase and lowercase letters, numbers and symbols.')"
			type="password"
			required
			maxlength="64"
			autocomplete="new-password"
			:placeholder="__('New password')"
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

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Save') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		<flux:link :href="route('dashboard')" wire:navigate>{{ __('Back to dashboard') }}</flux:link>
	</flux:text>
</div>
