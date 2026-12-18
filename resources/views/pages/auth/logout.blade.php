<?php

use App\Support\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::auth')] class extends Component
{
    public function logout(SecurityLog $securityLog): void
    {
        $securityLog->info('auth.logout');

        Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();

        $this->redirectRoute('login');
    }
};
?>

<div class="flex flex-col gap-3">
	<flux:button variant="danger" icon="arrow-right-start-on-rectangle" wire:click="logout" class="w-full">
		{{ __('Log Out') }}
	</flux:button>

	<flux:button :href="route('dashboard')" wire:navigate class="w-full">
		{{ __('Cancel') }}
	</flux:button>
</div>
