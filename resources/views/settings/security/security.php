<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public bool $allow_registration = true;

    public bool $require_email_verification = true;

    public bool $otp_enabled = true;

    public int $otp_length = 6;

    public int $otp_expires_minutes = 5;

    public int $otp_max_attempts = 5;

    public int $auth_max_attempts = 5;

    public int $auth_lockout_seconds = 60;

    public bool $auth_progressive_lockout = true;

    public int $password_min_length = 10;

    public bool $password_require_symbols = true;

    public bool $password_check_uncompromised = true;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->allow_registration = $settings->allow_registration;
        $this->require_email_verification = $settings->require_email_verification;
        $this->otp_enabled = $settings->otp_enabled;
        $this->otp_length = $settings->otp_length;
        $this->otp_expires_minutes = $settings->otp_expires_minutes;
        $this->otp_max_attempts = $settings->otp_max_attempts;
        $this->auth_max_attempts = $settings->auth_max_attempts;
        $this->auth_lockout_seconds = $settings->auth_lockout_seconds;
        $this->auth_progressive_lockout = $settings->auth_progressive_lockout;
        $this->password_min_length = $settings->password_min_length;
        $this->password_require_symbols = $settings->password_require_symbols;
        $this->password_check_uncompromised = $settings->password_check_uncompromised;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'allow_registration' => ['required', 'boolean'],
            'require_email_verification' => ['required', 'boolean'],
            'otp_enabled' => ['required', 'boolean'],
            'otp_length' => ['required', 'integer', 'min:4', 'max:8'],
            'otp_expires_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'otp_max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'auth_max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'auth_lockout_seconds' => ['required', 'integer', 'min:10', 'max:3600'],
            'auth_progressive_lockout' => ['required', 'boolean'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'password_require_symbols' => ['required', 'boolean'],
            'password_check_uncompromised' => ['required', 'boolean'],
        ]);

        $validated['updated_by'] = Auth::id();

        SystemSetting::current()->update($validated);

        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
