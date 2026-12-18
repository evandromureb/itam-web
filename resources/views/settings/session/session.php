<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public int $session_lifetime_minutes = 120;

    public int $password_confirm_timeout_minutes = 180;

    public int $idle_warning_seconds = 60;

    public int $external_request_timeout_seconds = 15;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->session_lifetime_minutes = $settings->session_lifetime_minutes;
        $this->password_confirm_timeout_minutes = $settings->password_confirm_timeout_minutes;
        $this->idle_warning_seconds = $settings->idle_warning_seconds;
        $this->external_request_timeout_seconds = $settings->external_request_timeout_seconds;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'session_lifetime_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'password_confirm_timeout_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'idle_warning_seconds' => ['required', 'integer', 'min:10', 'max:600'],
            'external_request_timeout_seconds' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $validated['updated_by'] = Auth::id();

        SystemSetting::current()->update($validated);

        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
