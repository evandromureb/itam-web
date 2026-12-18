<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Registros, Paginação e Retenção') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Limites de listagem, exportação e tempo de retenção de dados.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:input
                    wire:model="records_per_page"
                    type="number"
                    min="5"
                    max="200"
                    required
                    :label="__('Registros por página')"
                    :description="__('Quantidade padrão exibida nas tabelas.')"
                />

                <flux:input
                    wire:model="records_per_page_options"
                    required
                    :label="__('Opções de paginação')"
                    :description="__('Valores separados por vírgula (ex.: 10, 15, 25, 50, 100).')"
                />

                <flux:input
                    wire:model="max_export_records"
                    type="number"
                    min="100"
                    max="1000000"
                    required
                    :label="__('Limite de registros por exportação')"
                    :description="__('Quantidade máxima de linhas por arquivo exportado.')"
                />

                <flux:input
                    wire:model="audit_log_retention_days"
                    type="number"
                    min="7"
                    max="3650"
                    required
                    :label="__('Retenção de logs de auditoria (dias)')"
                    :description="__('Tempo que os registros de auditoria ficam armazenados.')"
                />

                <flux:input
                    wire:model="soft_delete_retention_days"
                    type="number"
                    min="1"
                    max="3650"
                    required
                    :label="__('Retenção na lixeira (dias)')"
                    :description="__('Dias até a exclusão definitiva de registros removidos.')"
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
