<?php

use App\Models\User;
use App\Support\LoginOtp;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $code = '';

    public string $status = '';

    #[Locked]
    public int $length = 6;

    public function mount(LoginOtp $loginOtp): void
    {
        if (! $loginOtp->pendingUser() instanceof User) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $this->length = $loginOtp->length();
    }

    public function verify(LoginOtp $loginOtp): void
    {
        $this->validate([
            'code' => ['required', 'string', 'digits:'.$loginOtp->length()],
        ]);

        $user = $this->pendingUserOrRedirect($loginOtp);

        if (! $user instanceof User) {
            return;
        }

        $throttleKey = 'login-otp:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, $loginOtp->maxAttempts())) {
            throw ValidationException::withMessages([
                'code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! $loginOtp->verify($user, $this->code)) {
            RateLimiter::hit($throttleKey);

            $this->reset('code');

            throw ValidationException::withMessages([
                'code' => __('The provided code is invalid or has expired.'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $remember = $loginOtp->shouldRemember();
        $loginOtp->clear();

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        Auth::login($user, $remember);
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    public function resend(LoginOtp $loginOtp): void
    {
        $user = $this->pendingUserOrRedirect($loginOtp);

        if (! $user instanceof User) {
            return;
        }

        $throttleKey = 'login-otp-resend:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $this->addError('code', __('Please wait :seconds seconds before requesting a new code.', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ]));

            return;
        }

        RateLimiter::hit($throttleKey);

        $loginOtp->send($user);

        $this->reset('code');
        $this->resetErrorBag();
        $this->status = __('A new code has been sent to your email.');
    }

    private function pendingUserOrRedirect(LoginOtp $loginOtp): ?User
    {
        $user = $loginOtp->pendingUser();

        if (! $user instanceof User) {
            $this->redirectRoute('login', navigate: true);
        }

        return $user;
    }
};
?>

<div class="flex flex-col gap-6">
	@if ($status)
		<flux:callout variant="success" icon="check-circle" :heading="$status" role="status" />
	@endif

	<form wire:submit="verify" class="flex flex-col items-center gap-6">
		<flux:otp
			wire:model="code"
			:length="$length"
			:label="__('Verification code')"
			label:sr-only
			autocomplete="one-time-code"
			class="mx-auto"
		/>

		<flux:button variant="primary" type="submit" class="w-full">
			{{ __('Confirm') }}
		</flux:button>
	</form>

	<div class="flex flex-col items-center gap-2 text-sm">
		<flux:button variant="ghost" size="sm" wire:click="resend">
			{{ __('Resend code') }}
		</flux:button>

		<flux:link :href="route('login')" wire:navigate>{{ __('Back to login') }}</flux:link>
	</div>
</div>
