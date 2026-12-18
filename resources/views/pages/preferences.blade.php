<?php

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\LoginOtp;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    private const array BOOLEAN_FIELDS = ['sidebar_collapsed', 'layout_boxed', 'content_centralizer', 'notifications_enabled'];

    private const array INTEGER_FIELDS = ['records_per_page', 'dashboard_refresh_seconds', 'dashboard_default_period_days'];

    public string $theme = '';

    public string $sidebar_collapsed = '';

    public string $layout_boxed = '';

    public string $content_centralizer = '';

    public string $locale = '';

    public string $timezone = '';

    public string $date_format = '';

    public string $time_format = '';

    public string $records_per_page = '';

    public string $dashboard_refresh_seconds = '';

    public string $dashboard_default_period_days = '';

    public string $notifications_enabled = '';

    public bool $two_factor_enabled = false;

    #[Locked]
    public bool $otpEnforcedBySystem = false;

    public function mount(LoginOtp $loginOtp): void
    {
        $user = $this->user();

        foreach (array_keys(UserSetting::SYSTEM_DEFAULTS) as $field) {
            $value = $user->settings->{$field};

            $this->{$field} = match (true) {
                $value === null => '',
                is_bool($value) => $value ? '1' : '0',
                default => (string) $value,
            };
        }

        $this->two_factor_enabled = $user->two_factor_enabled;
        $this->otpEnforcedBySystem = $loginOtp->isEnabled();
    }

    public function save(): void
    {
        $user = $this->user();

        $validated = $this->validate([
            'theme' => ['nullable', Rule::in(['system', 'light', 'dark'])],
            'sidebar_collapsed' => ['nullable', Rule::in(['0', '1'])],
            'layout_boxed' => ['nullable', Rule::in(['0', '1'])],
            'content_centralizer' => ['nullable', Rule::in(['0', '1'])],
            'locale' => ['nullable', Rule::in(['pt_BR', 'en', 'es'])],
            'timezone' => ['nullable', 'string', 'timezone:all', 'max:64'],
            'date_format' => ['nullable', 'string', 'max:20'],
            'time_format' => ['nullable', 'string', 'max:20'],
            'records_per_page' => ['nullable', 'integer', Rule::in($this->recordsPerPageOptions())],
            'dashboard_refresh_seconds' => ['nullable', 'integer', 'min:10', 'max:3600'],
            'dashboard_default_period_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'notifications_enabled' => ['nullable', Rule::in(['0', '1'])],
            'two_factor_enabled' => ['boolean'],
        ]);

        $payload = [];

        foreach (array_keys(UserSetting::SYSTEM_DEFAULTS) as $field) {
            $value = $validated[$field] ?? null;

            $payload[$field] = match (true) {
                $value === null || $value === '' => null,
                in_array($field, self::BOOLEAN_FIELDS, true) => $value === '1',
                in_array($field, self::INTEGER_FIELDS, true) => (int) $value,
                default => $value,
            };
        }

        $user->settings()->updateOrCreate([], $payload);

        if (! $this->otpEnforcedBySystem) {
            $user->forceFill(['two_factor_enabled' => $validated['two_factor_enabled']])->save();
        }

        $this->js('window.ItamUserPreferences?.apply('.json_encode($this->clientPreferences($user->fresh())).')');

        Flux::toast(variant: 'success', text: __('Preferências salvas com sucesso.'));
    }

    /**
     * @return list<int>
     */
    public function recordsPerPageOptions(): array
    {
        return array_map(intval(...), (array) (SystemSetting::currentOrNull()?->records_per_page_options ?? [10, 15, 25, 50, 100]));
    }

    /**
     * @return array{theme: string|null, sidebarCollapsed: bool|null}
     */
    private function clientPreferences(User $user): array
    {
        return [
            'theme' => $user->settings->theme,
            'sidebarCollapsed' => $user->settings->sidebar_collapsed,
        ];
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
};
?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Minhas preferências') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Campos em "Padrão do sistema" seguem as configurações definidas pelo administrador.') }}</flux:text>
    </div>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Aparência') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Tema e layout do painel.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:select wire:model="theme" :label="__('Tema')">
                    <flux:select.option value="">{{ __('Padrão do sistema') }}</flux:select.option>
                    <flux:select.option value="system">{{ __('Sistema operacional') }}</flux:select.option>
                    <flux:select.option value="light">{{ __('Claro') }}</flux:select.option>
                    <flux:select.option value="dark">{{ __('Escuro') }}</flux:select.option>
                </flux:select>

                @foreach ([
                    'sidebar_collapsed' => __('Menu lateral recolhido'),
                    'layout_boxed' => __('Layout centralizado (boxed)'),
                    'content_centralizer' => __('Centralizar conteúdo principal'),
                ] as $field => $label)
                    <flux:select wire:model="{{ $field }}" :label="$label">
                        <flux:select.option value="">{{ __('Padrão do sistema') }}</flux:select.option>
                        <flux:select.option value="1">{{ __('Sim') }}</flux:select.option>
                        <flux:select.option value="0">{{ __('Não') }}</flux:select.option>
                    </flux:select>
                @endforeach
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Regional') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Idioma, fuso horário e formatos de data e hora.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:select wire:model="locale" :label="__('Idioma')">
                    <flux:select.option value="">{{ __('Padrão do sistema') }}</flux:select.option>
                    <flux:select.option value="pt_BR">Português (Brasil)</flux:select.option>
                    <flux:select.option value="en">English</flux:select.option>
                    <flux:select.option value="es">Español</flux:select.option>
                </flux:select>

                <flux:input wire:model="timezone" :label="__('Fuso horário')" :description="__('Ex.: America/Sao_Paulo, UTC.')" :placeholder="__('Padrão do sistema')" maxlength="64" />

                <flux:input wire:model="date_format" :label="__('Formato de data')" :description="__('Formato PHP, ex.: d/m/Y ou Y-m-d.')" :placeholder="__('Padrão do sistema')" maxlength="20" />

                <flux:input wire:model="time_format" :label="__('Formato de hora')" :description="__('Formato PHP, ex.: H:i ou h:i A.')" :placeholder="__('Padrão do sistema')" maxlength="20" />
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Listagens, dashboard e notificações') }}</flux:heading>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:select wire:model="records_per_page" :label="__('Registros por página')">
                    <flux:select.option value="">{{ __('Padrão do sistema') }}</flux:select.option>
                    @foreach ($this->recordsPerPageOptions() as $option)
                        <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="dashboard_refresh_seconds" type="number" min="10" max="3600" :label="__('Atualização do dashboard (segundos)')" :placeholder="__('Padrão do sistema')" />

                <flux:input wire:model="dashboard_default_period_days" type="number" min="1" max="365" :label="__('Período padrão do dashboard (dias)')" :placeholder="__('Padrão do sistema')" />

                <flux:select wire:model="notifications_enabled" :label="__('Notificações')">
                    <flux:select.option value="">{{ __('Padrão do sistema') }}</flux:select.option>
                    <flux:select.option value="1">{{ __('Ativadas') }}</flux:select.option>
                    <flux:select.option value="0">{{ __('Desativadas') }}</flux:select.option>
                </flux:select>
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Segurança') }}</flux:heading>
            </div>

            @if ($otpEnforcedBySystem)
                <flux:text>{{ __('A autenticação em dois fatores é obrigatória para todos os usuários.') }}</flux:text>
            @else
                <flux:switch wire:model="two_factor_enabled" :label="__('Autenticação em dois fatores')" :description="__('Solicita um código enviado por e-mail a cada login.')" />
            @endif
        </div>
    </flux:card>

    <div class="flex items-center justify-end gap-4">
        <flux:button variant="primary" type="submit">{{ __('Salvar') }}</flux:button>
    </div>
</form>
