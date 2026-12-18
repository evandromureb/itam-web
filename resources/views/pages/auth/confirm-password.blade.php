<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $password = '';

    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $throttleKey = 'confirm-password:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'password' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! Auth::guard('web')->validate(['email' => $user->email, 'password' => $this->password])) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        RateLimiter::clear($throttleKey);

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
