<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public ?string $terms_of_use = null;

    public ?string $privacy_policy = null;

    public bool $require_terms_acceptance = false;

    public ?string $terms_of_use_updated_at = null;

    public ?string $privacy_policy_updated_at = null;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->terms_of_use = $settings->terms_of_use;
        $this->privacy_policy = $settings->privacy_policy;
        $this->require_terms_acceptance = $settings->require_terms_acceptance;
        $this->terms_of_use_updated_at = $settings->terms_of_use_updated_at?->format('d/m/Y H:i');
        $this->privacy_policy_updated_at = $settings->privacy_policy_updated_at?->format('d/m/Y H:i');
    }

    public function save(): void
    {
        $validated = $this->validate([
            'terms_of_use' => ['nullable', 'string'],
            'privacy_policy' => ['nullable', 'string'],
            'require_terms_acceptance' => ['required', 'boolean'],
        ]);

        $settings = SystemSetting::current();
        $now = now();

        $payload = [
            'terms_of_use' => $validated['terms_of_use'],
            'privacy_policy' => $validated['privacy_policy'],
            'require_terms_acceptance' => $validated['require_terms_acceptance'],
            'updated_by' => Auth::id(),
        ];

        if ($validated['terms_of_use'] !== $settings->terms_of_use) {
            $payload['terms_of_use_updated_at'] = $now;
            $this->terms_of_use_updated_at = $now->format('d/m/Y H:i');
        }

        if ($validated['privacy_policy'] !== $settings->privacy_policy) {
            $payload['privacy_policy_updated_at'] = $now;
            $this->privacy_policy_updated_at = $now->format('d/m/Y H:i');
        }

        $settings->update($payload);

        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
