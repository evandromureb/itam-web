<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Sessão e Timeouts') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Tempos de expiração de sessão, reconfirmação de senha e requisições externas.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:input
                    wire:model="session_lifetime_minutes"
                    type="number"
                    min="5"
                    max="1440"
                    required
                    :label="__('Tempo de sessão (minutos)')"
                    :description="__('Minutos de inatividade até a sessão expirar.')"
                />

                <flux:input
                    wire:model="password_confirm_timeout_minutes"
                    type="number"
                    min="5"
                    max="1440"
                    required
                    :label="__('Timeout de confirmação de senha (minutos)')"
                    :description="__('Minutos até exigir novamente a senha em áreas sensíveis.')"
                />

                <flux:input
                    wire:model="idle_warning_seconds"
                    type="number"
                    min="10"
                    max="600"
                    required
                    :label="__('Aviso pré-expiração (segundos)')"
                    :description="__('Antecedência do aviso visual antes da sessão encerrar.')"
                />

                <flux:input
                    wire:model="external_request_timeout_seconds"
                    type="number"
                    min="1"
                    max="120"
                    required
                    :label="__('Timeout de requisições externas (segundos)')"
                    :description="__('Tempo máximo de espera em integrações e webhooks.')"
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
