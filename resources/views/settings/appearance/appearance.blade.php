<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Identidade Visual') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Logomarcas e favicon exibidos no sistema.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="space-y-2">
                    <flux:input
                        wire:model="logo"
                        type="file"
                        accept=".png,.jpg,.jpeg,.webp,.svg"
                        :label="__('Logomarca (tema claro)')"
                        :description="__('PNG, JPG, WEBP ou SVG até 2 MB.')"
                    />

                    @if ($logo_path)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                            <img src="{{ Storage::disk('settings')->url($logo_path) }}" alt="Logo" class="h-8 max-w-full object-contain" />
                            <flux:button type="button" size="xs" variant="ghost" wire:click="removeLogo">
                                {{ __('Remover') }}
                            </flux:button>
                        </div>
                    @endif
                </div>

                <div class="space-y-2">
                    <flux:input
                        wire:model="logo_dark"
                        type="file"
                        accept=".png,.jpg,.jpeg,.webp,.svg"
                        :label="__('Logomarca (tema escuro)')"
                        :description="__('PNG, JPG, WEBP ou SVG até 2 MB.')"
                    />

                    @if ($logo_dark_path)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-zinc-900 p-2 dark:border-zinc-700">
                            <img src="{{ Storage::disk('settings')->url($logo_dark_path) }}" alt="Logo dark" class="h-8 max-w-full object-contain" />
                            <flux:button type="button" size="xs" variant="ghost" wire:click="removeLogoDark">
                                {{ __('Remover') }}
                            </flux:button>
                        </div>
                    @endif
                </div>

                <div class="space-y-2">
                    <flux:input
                        wire:model="favicon"
                        type="file"
                        accept=".ico,.png,.svg"
                        :label="__('Favicon')"
                        :description="__('ICO, PNG ou SVG até 512 KB.')"
                    />

                    @if ($favicon_path)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                            <img src="{{ Storage::disk('settings')->url($favicon_path) }}" alt="Favicon" class="h-6 w-6 object-contain" />
                            <flux:button type="button" size="xs" variant="ghost" wire:click="removeFavicon">
                                {{ __('Remover') }}
                            </flux:button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Layout e Dashboard') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Comportamento visual do painel, navegação e indicadores.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <flux:input
                    wire:model="dashboard_refresh_seconds"
                    type="number"
                    min="10"
                    max="3600"
                    :label="__('Atualização automática (segundos)')"
                    :description="__('Deixe vazio para desativar o auto-refresh.')"
                />

                <flux:input
                    wire:model="dashboard_default_period_days"
                    type="number"
                    min="1"
                    max="365"
                    required
                    :label="__('Período padrão do dashboard (dias)')"
                    :description="__('Intervalo padrão dos gráficos e métricas.')"
                />
            </div>

            <div class="space-y-4">
                <flux:switch
                    wire:model="layout_boxed"
                    :label="__('Layout centralizado (boxed)')"
                    :description="__('Limita a largura máxima do layout a um container centralizado.')"
                />

                <flux:switch
                    wire:model="content_centralizer"
                    :label="__('Centralizar conteúdo principal')"
                    :description="__('Centraliza vertical e horizontalmente o conteúdo principal da página.')"
                />

                <flux:switch
                    wire:model="pwa_mode"
                    :label="__('Modo SPA (wire:navigate)')"
                    :description="__('Navega entre páginas sem recarregar todo o documento.')"
                />
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Padrões do usuário') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Aparência inicial de cada usuário até ele escolher a própria.') }}</flux:text>
            </div>

            <div class="space-y-6">
                <flux:select
                    wire:model="default_theme"
                    :label="__('Tema padrão')"
                    :description="__('Aparência inicial para novos usuários.')"
                >
                    <flux:select.option value="system">{{ __('Sistema') }}</flux:select.option>
                    <flux:select.option value="light">{{ __('Claro') }}</flux:select.option>
                    <flux:select.option value="dark">{{ __('Escuro') }}</flux:select.option>
                </flux:select>

                <flux:switch
                    wire:model="sidebar_collapsed_default"
                    :label="__('Sidebar recolhida por padrão')"
                    :description="__('Inicia a barra lateral recolhida ao abrir o sistema.')"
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
