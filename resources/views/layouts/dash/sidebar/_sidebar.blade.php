<flux:sidebar
	sticky
	collapsible
	class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
>
	<x-layouts::dash.sidebar.header/>

	@foreach (template()->sidebarSections() as $section)
		@if ($section['type'] === 'spacer')
			<flux:sidebar.spacer/>
		@else
			<flux:sidebar.nav>
				@foreach ($section['items'] as $item)
					@if ($item['type'] === 'item')
						<x-layouts::dash.sidebar.item
							:icon="$item['icon'] ?? null"
							:href="template()->href($item)"
							:route="$item['route'] ?? null"
						>
							{{ $item['title'] }}
						</x-layouts::dash.sidebar.item>
					@elseif ($item['type'] === 'drop')
						<x-layouts::dash.sidebar.drop
							:heading="$item['title']"
							:icon="$item['icon'] ?? null"
							:route="collect($item['items'])->pluck('route')->filter()->values()->all()"
						>
							@foreach ($item['items'] as $child)
								<x-layouts::dash.sidebar.drop-item
									:icon="$child['icon'] ?? null"
									:href="template()->href($child)"
									:route="$child['route'] ?? null"
								>
									{{ $child['title'] }}
								</x-layouts::dash.sidebar.drop-item>
							@endforeach
						</x-layouts::dash.sidebar.drop>
					@elseif ($item['type'] === 'group')
						<x-layouts::dash.sidebar.group :heading="$item['title'] ?? $item['heading'] ?? null">
							@foreach ($item['items'] as $child)
								@if ($child['type'] === 'item')
									<x-layouts::dash.sidebar.item
										:icon="$child['icon'] ?? null"
										:href="template()->href($child)"
										:route="$child['route'] ?? null"
									>
										{{ $child['title'] }}
									</x-layouts::dash.sidebar.item>
								@elseif ($child['type'] === 'drop')
									<x-layouts::dash.sidebar.drop
										:heading="$child['title']"
										:icon="$child['icon'] ?? null"
										:route="collect($child['items'])->pluck('route')->filter()->values()->all()"
									>
										@foreach ($child['items'] as $dropChild)
											<x-layouts::dash.sidebar.drop-item
												:icon="$dropChild['icon'] ?? null"
												:href="template()->href($dropChild)"
												:route="$dropChild['route'] ?? null"
											>
												{{ $dropChild['title'] }}
											</x-layouts::dash.sidebar.drop-item>
										@endforeach
									</x-layouts::dash.sidebar.drop>
								@endif
							@endforeach
						</x-layouts::dash.sidebar.group>
					@endif
				@endforeach
			</flux:sidebar.nav>
		@endif
	@endforeach
</flux:sidebar>
