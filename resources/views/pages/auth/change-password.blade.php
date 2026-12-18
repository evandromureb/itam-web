<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public bool $passwordChanged = false;

    public function updatePassword(): void
    {
        $validated = $this->validate([
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update(['password' => $validated['password']]);

        $this->reset('password', 'password_confirmation');
        $this->passwordChanged = true;
    }
};
?>

<div class="flex flex-col gap-6">
	@if ($passwordChanged)
		<flux:callout variant="success" icon="check-circle" :heading="__('Your password has been changed.')" role="status" />
	@endif

	<form wire:submit="updatePassword" class="flex flex-col gap-6">
		<flux:input
			wire:model="password"
			:label="__('New password')"
			type="password"
			required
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
			{{ __('Save') }}
		</flux:button>
	</form>

	<flux:text class="text-center">
		<flux:link :href="route('dashboard')" wire:navigate>{{ __('Back to dashboard') }}</flux:link>
	</flux:text>
</div>
