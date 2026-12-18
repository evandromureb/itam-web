<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public int $records_per_page = 15;

    public string $records_per_page_options = '10, 15, 25, 50, 100';

    public int $max_export_records = 10000;

    public int $audit_log_retention_days = 365;

    public int $soft_delete_retention_days = 90;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->records_per_page = $settings->records_per_page;
        $this->records_per_page_options = implode(', ', $settings->records_per_page_options ?? [10, 15, 25, 50, 100]);
        $this->max_export_records = $settings->max_export_records;
        $this->audit_log_retention_days = $settings->audit_log_retention_days;
        $this->soft_delete_retention_days = $settings->soft_delete_retention_days;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'records_per_page' => ['required', 'integer', 'min:5', 'max:200'],
            'records_per_page_options' => ['required', 'string', 'max:100'],
            'max_export_records' => ['required', 'integer', 'min:100', 'max:1000000'],
            'audit_log_retention_days' => ['required', 'integer', 'min:7', 'max:3650'],
            'soft_delete_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $options = collect(explode(',', $validated['records_per_page_options']))
            ->map(fn (string $value): int => (int) trim($value))
            ->filter(fn (int $value): bool => $value >= 5 && $value <= 200)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($options === []) {
            $this->addError('records_per_page_options', __('Informe ao menos um número válido entre 5 e 200, separado por vírgula.'));

            return;
        }

        SystemSetting::current()->update([
            'records_per_page' => $validated['records_per_page'],
            'records_per_page_options' => $options,
            'max_export_records' => $validated['max_export_records'],
            'audit_log_retention_days' => $validated['audit_log_retention_days'],
            'soft_delete_retention_days' => $validated['soft_delete_retention_days'],
            'updated_by' => Auth::id(),
        ]);

        $this->records_per_page_options = implode(', ', $options);
        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
