<?php

use App\Models\User;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 900;

    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = request()->string('email')->value();
    }

    public function resetPassword(AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        $limit = new AuthLimit('reset-password', (string) request()->ip(), self::MAX_ATTEMPTS, self::DECAY_SECONDS, progressive: true);

        $rateLimiter->ensureIsNotRateLimited('email', $limit);

        $this->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($securityLog): void {
                if ($user->hasUsedPassword($this->password)) {
                    throw ValidationException::withMessages([
                        'password' => __('This password was used recently. Choose a different one.'),
                    ]);
                }

                $user->forceFill([
                    'password' => $this->password,
                    'force_password_change' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                $securityLog->info('auth.password.reset', ['user_id' => $user->getKey()]);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $rateLimiter->hit($limit);

            $securityLog->warning('auth.password.reset_failed', [
                'email' => Str::lower($this->email),
                'status' => $status,
            ]);

            throw ValidationException::withMessages([
                'email' => __('passwords.token'),
            ]);
        }

        $rateLimiter->clear($limit);

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
};
?>

<div class="flex flex-col gap-6">
	<form wire:submit="resetPassword" class="flex flex-col gap-6">
		<flux:input
			wire:model="email"
			:label="__('Email address')"
			type="email"
			required
			autocomplete="email"
		/>

		<flux:input
			wire:model="password"
			:label="__('New password')"
			:description:trailing="__('Between 10 and 64 characters, with uppercase and lowercase letters, numbers and symbols.')"
			type="password"
			required
			maxlength="64"
			autofocus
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
			{{ __('Reset Password') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		<flux:link :href="route('login')" wire:navigate>{{ __('Back to login') }}</flux:link>
	</flux:text>
</div>
