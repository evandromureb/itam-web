<?php

use App\Models\SystemSetting;
use App\Models\User;
use App\Rules\FullName;
use App\Support\AuthLimit;
use App\Support\AuthRateLimiter;
use App\Support\LoginOtp;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public const int MAX_ATTEMPTS = 10;

    public const int DECAY_SECONDS = 600;

    public const int ACCOUNTS_MAX_ATTEMPTS = 3;

    public const int ACCOUNTS_DECAY_SECONDS = 3600;

    public string $name = '';

    public string $email = '';

    public string $email_confirmation = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $accept_terms = false;

    public bool $accept_privacy = false;

    public function mount(): void
    {
        abort_unless(SystemSetting::current()->allow_registration, 404);
    }

    public function register(LoginOtp $loginOtp, AuthRateLimiter $rateLimiter, SecurityLog $securityLog): void
    {
        abort_unless(SystemSetting::current()->allow_registration, 404);

        $attemptsLimit = new AuthLimit('register', (string) request()->ip(), self::MAX_ATTEMPTS, self::DECAY_SECONDS);
        $accountsLimit = new AuthLimit('register-accounts', (string) request()->ip(), self::ACCOUNTS_MAX_ATTEMPTS, self::ACCOUNTS_DECAY_SECONDS);

        $rateLimiter->ensureIsNotRateLimited('email', $attemptsLimit, $accountsLimit);
        $rateLimiter->hit($attemptsLimit);

        $this->name = FullName::normalize($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', new FullName],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'confirmed', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'accept_terms' => ['accepted'],
            'accept_privacy' => ['accepted'],
        ]);

        $rateLimiter->hit($accountsLimit);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        event(new Registered($user));

        session()->forget('url.intended');

        $securityLog->info('auth.registered', ['user_id' => $user->getKey()]);

        if (! $loginOtp->requiresEmailConfirmation()) {
            Auth::login($user);
            Session::regenerate();

            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        $loginOtp->start($user, false);

        $this->redirectRoute('login.otp', navigate: true);
    }
};
?>

<div class="flex flex-col gap-6">
	<form wire:submit="register" class="flex flex-col gap-6">
		<flux:input
			wire:model="name"
			:label="__('Full name')"
			type="text"
			required
			autofocus
			autocomplete="name"
			maxlength="255"
			:placeholder="__('First and last name')"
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
			:description:trailing="__('Between 10 and 64 characters, with uppercase and lowercase letters, numbers and symbols.')"
			type="password"
			required
			maxlength="64"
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
