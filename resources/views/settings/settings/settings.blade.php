<div class="space-y-6">
    <div class="border-b border-zinc-200 dark:border-zinc-700 overflow-x-auto">
        <flux:navbar>
            @foreach ($this->tabs() as $key => $item)
                <flux:navbar.item
                    :icon="$item['icon']"
                    wire:click="selectTab('{{ $key }}')"
                    :current="$tab === $key"
                    class="cursor-pointer"
                >
                    {{ $item['label'] }}
                </flux:navbar.item>
            @endforeach
        </flux:navbar>
    </div>

    <div>
        <livewire:dynamic-component :is="'settings::'.$tab" :key="'settings-tab-'.$tab" />
    </div>
</div>
