@props([
	'heading' => null,
	'expandable' => false,
	'expanded' => true,
	'icon' => null,
])

@if ($expandable)
	<flux:sidebar.group
		expandable
		:heading="$heading"
		:expanded="$expanded"
		:icon="$icon"
		{{ $attributes }}
	>
		{{ $slot }}
	</flux:sidebar.group>
@else
	{{-- flux:sidebar.group hides its children when the sidebar is collapsed, so only the heading is hidden here. --}}
	<div {{ $attributes->class('flex flex-col min-w-0') }} data-flux-sidebar-group>
		@if (filled($heading))
			<div class="px-3 py-2 text-sm text-zinc-400 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">{{ $heading }}</div>
		@endif

		{{ $slot }}
	</div>
@endif
