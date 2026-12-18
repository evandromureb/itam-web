<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Operação e Sistema') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Modo de manutenção lógico e envio global de notificações.') }}</flux:text>
            </div>

            <div class="space-y-4">
                <flux:switch
                    wire:model="notifications_enabled"
                    :label="__('Ativar notificações do sistema')"
                    :description="__('Controla o envio global de notificações para os usuários.')"
                />

                <flux:switch
                    wire:model="maintenance_mode"
                    :label="__('Modo de manutenção')"
                    :description="__('Bloqueia o acesso de usuários comuns enquanto o sistema passa por manutenção.')"
                />
            </div>

            <flux:textarea
                wire:model="maintenance_message"
                rows="4"
                :label="__('Mensagem de manutenção')"
                :description="__('Texto exibido aos usuários quando o modo de manutenção estiver ativo.')"
            />

            <div class="flex items-center justify-end gap-4">
                <flux:button variant="primary" type="submit">
                    {{ __('Salvar') }}
                </flux:button>
            </div>
        </div>
    </flux:card>
</form>
