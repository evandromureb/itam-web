<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public string $app_name = '';

    public string $timezone = '';

    public string $locale = '';

    public string $date_format = '';

    public string $time_format = '';

    public string $currency = '';

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->app_name = $settings->app_name;
        $this->timezone = $settings->timezone;
        $this->locale = $settings->locale;
        $this->date_format = $settings->date_format;
        $this->time_format = $settings->time_format;
        $this->currency = $settings->currency;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'string', 'timezone:all', 'max:64'],
            'locale' => ['required', 'string', 'max:10'],
            'date_format' => ['required', 'string', 'max:20'],
            'time_format' => ['required', 'string', 'max:20'],
            'currency' => ['required', 'string', 'size:3'],
        ]);

        $validated['currency'] = strtoupper($validated['currency']);
        $validated['updated_by'] = Auth::id();

        SystemSetting::current()->update($validated);

        $this->currency = $validated['currency'];
        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
