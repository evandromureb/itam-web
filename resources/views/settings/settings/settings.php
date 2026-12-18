<?php

declare(strict_types=1);

use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $tab = 'general';

    public function mount(): void
    {
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'general';
        }
    }

    public function selectTab(string $tab): void
    {
        if (array_key_exists($tab, $this->tabs())) {
            $this->tab = $tab;
        }
    }

    /**
     * @return array<string, array{label: string, icon: string}>
     */
    public function tabs(): array
    {
        return [
            'general' => ['label' => __('Geral'), 'icon' => 'cog-6-tooth'],
            'appearance' => ['label' => __('Aparência'), 'icon' => 'paint-brush'],
            'records' => ['label' => __('Registros'), 'icon' => 'table-cells'],
            'session' => ['label' => __('Sessão e Timeouts'), 'icon' => 'clock'],
            'security' => ['label' => __('Segurança'), 'icon' => 'shield-check'],
            'legal' => ['label' => __('Legal'), 'icon' => 'document-text'],
            'system' => ['label' => __('Sistema'), 'icon' => 'wrench-screwdriver'],
        ];
    }
};
