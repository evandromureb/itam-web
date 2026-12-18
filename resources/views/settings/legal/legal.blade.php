<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Documentos Legais') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Termos de Uso e Política de Privacidade exibidos aos usuários.') }}</flux:text>
            </div>

            <flux:switch
                wire:model="require_terms_acceptance"
                :label="__('Exigir aceite dos termos no cadastro')"
                :description="__('Obriga novos usuários a aceitarem os Termos de Uso e a Política de Privacidade.')"
            />

            <div class="space-y-2">
                <flux:textarea
                    wire:model="terms_of_use"
                    rows="8"
                    :label="__('Termos de Uso')"
                    :description="$terms_of_use_updated_at ? __('Última atualização em :date.', ['date' => $terms_of_use_updated_at]) : __('Conteúdo dos Termos de Uso do sistema.')"
                />
            </div>

            <div class="space-y-2">
                <flux:textarea
                    wire:model="privacy_policy"
                    rows="8"
                    :label="__('Política de Privacidade')"
                    :description="$privacy_policy_updated_at ? __('Última atualização em :date.', ['date' => $privacy_policy_updated_at]) : __('Conteúdo da Política de Privacidade do sistema.')"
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
