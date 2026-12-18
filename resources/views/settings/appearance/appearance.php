<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public mixed $logo = null;

    public mixed $logo_dark = null;

    public mixed $favicon = null;

    public ?string $logo_path = null;

    public ?string $logo_dark_path = null;

    public ?string $favicon_path = null;

    public string $default_theme = 'system';

    public bool $layout_boxed = false;

    public bool $content_centralizer = false;

    public bool $pwa_mode = true;

    public bool $sidebar_collapsed_default = false;

    public ?int $dashboard_refresh_seconds = null;

    public int $dashboard_default_period_days = 30;

    public function mount(): void
    {
        $settings = SystemSetting::current();

        $this->logo_path = $settings->logo_path;
        $this->logo_dark_path = $settings->logo_dark_path;
        $this->favicon_path = $settings->favicon_path;
        $this->default_theme = $settings->default_theme;
        $this->layout_boxed = $settings->layout_boxed;
        $this->content_centralizer = $settings->content_centralizer;
        $this->pwa_mode = $settings->pwa_mode;
        $this->sidebar_collapsed_default = $settings->sidebar_collapsed_default;
        $this->dashboard_refresh_seconds = $settings->dashboard_refresh_seconds;
        $this->dashboard_default_period_days = $settings->dashboard_default_period_days;
    }

    public function removeLogo(): void
    {
        $this->removeBrandingFile('logo_path');
    }

    public function removeLogoDark(): void
    {
        $this->removeBrandingFile('logo_dark_path');
    }

    public function removeFavicon(): void
    {
        $this->removeBrandingFile('favicon_path');
    }

    public function save(): void
    {
        $validated = $this->validate([
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'logo_dark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg', 'max:512'],
            'default_theme' => ['required', 'string', Rule::in(['system', 'light', 'dark'])],
            'layout_boxed' => ['required', 'boolean'],
            'content_centralizer' => ['required', 'boolean'],
            'pwa_mode' => ['required', 'boolean'],
            'sidebar_collapsed_default' => ['required', 'boolean'],
            'dashboard_refresh_seconds' => ['nullable', 'integer', 'min:10', 'max:3600'],
            'dashboard_default_period_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $settings = SystemSetting::current();

        $payload = [
            'default_theme' => $validated['default_theme'],
            'layout_boxed' => $validated['layout_boxed'],
            'content_centralizer' => $validated['content_centralizer'],
            'pwa_mode' => $validated['pwa_mode'],
            'sidebar_collapsed_default' => $validated['sidebar_collapsed_default'],
            'dashboard_refresh_seconds' => $validated['dashboard_refresh_seconds'],
            'dashboard_default_period_days' => $validated['dashboard_default_period_days'],
            'updated_by' => Auth::id(),
        ];

        if ($this->logo !== null) {
            if ($settings->logo_path !== null) {
                Storage::disk('settings')->delete($settings->logo_path);
            }

            $payload['logo_path'] = $this->logo->store('branding', 'settings');
            $this->logo_path = $payload['logo_path'];
            $this->logo = null;
        }

        if ($this->logo_dark !== null) {
            if ($settings->logo_dark_path !== null) {
                Storage::disk('settings')->delete($settings->logo_dark_path);
            }

            $payload['logo_dark_path'] = $this->logo_dark->store('branding', 'settings');
            $this->logo_dark_path = $payload['logo_dark_path'];
            $this->logo_dark = null;
        }

        if ($this->favicon !== null) {
            if ($settings->favicon_path !== null) {
                Storage::disk('settings')->delete($settings->favicon_path);
            }

            $payload['favicon_path'] = $this->favicon->store('branding', 'settings');
            $this->favicon_path = $payload['favicon_path'];
            $this->favicon = null;
        }

        $settings->update($payload);

        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }

    private function removeBrandingFile(string $column): void
    {
        $settings = SystemSetting::current();
        $path = $settings->{$column};

        if (is_string($path) && $path !== '') {
            Storage::disk('settings')->delete($path);
        }

        $settings->update([
            $column => null,
            'updated_by' => Auth::id(),
        ]);

        $this->{$column} = null;
        Flux::toast(variant: 'success', text: __('Configurações salvas com sucesso.'));
    }
};
