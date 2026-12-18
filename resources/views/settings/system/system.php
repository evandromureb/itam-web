<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public bool $maintenance_mode = false;

    public ?string $maintenance_message = null;

    public bool $notifications_enabled = true;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->maintenance_mode = $settings->maintenance_mode;
        $this->maintenance_message = $settings->maintenance_message;
        $this->notifications_enabled = $settings->notifications_enabled;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'maintenance_mode' => ['required', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
            'notifications_enabled' => ['required', 'boolean'],
        ]);

        $validated['updated_by'] = Auth::id();

        SystemSetting::current()->update($validated);

        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
