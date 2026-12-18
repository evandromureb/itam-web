<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Configurações Gerais') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Identidade básica e moeda usadas em todo o sistema.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:input
                    wire:model="app_name"
                    :label="__('Nome do sistema')"
                    :description="__('Nome exibido na interface e nos e-mails enviados.')"
                    required
                    maxlength="120"
                />

                <flux:input
                    wire:model="currency"
                    :label="__('Moeda padrão (ISO 4217)')"
                    :description="__('Código de 3 letras, ex.: BRL, USD, EUR.')"
                    required
                    maxlength="3"
                />
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Padrões do usuário') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Valores iniciais das preferências de cada usuário: idioma, fuso horário e formatos de data e hora.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:select
                    wire:model="locale"
                    :label="__('Idioma padrão')"
                    :description="__('Idioma padrão da interface do sistema.')"
                >
                    <flux:select.option value="pt_BR">Português (Brasil)</flux:select.option>
                    <flux:select.option value="en">English</flux:select.option>
                    <flux:select.option value="es">Español</flux:select.option>
                </flux:select>

                <flux:input
                    wire:model="timezone"
                    :label="__('Fuso horário')"
                    :description="__('Ex.: America/Sao_Paulo, UTC.')"
                    required
                    maxlength="64"
                />

                <flux:input
                    wire:model="date_format"
                    :label="__('Formato de data')"
                    :description="__('Formato PHP, ex.: d/m/Y ou Y-m-d.')"
                    required
                    maxlength="20"
                />

                <flux:input
                    wire:model="time_format"
                    :label="__('Formato de hora')"
                    :description="__('Formato PHP, ex.: H:i ou h:i A.')"
                    required
                    maxlength="20"
                />
            </div>

            <div class="flex items-center justify-end gap-4">
                <flux:button variant="primary" type="submit">
                    {{ __('Salvar') }}
                </flux:button>
            </div>
        </div>
    </flux:card>
</form>
