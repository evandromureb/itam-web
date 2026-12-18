@props([
	'icon' => null,
	'href' => '#',
	'route' => null,
	'current' => null,
])

@php
	if ($current === null && filled($route)) {
		$current = request()->routeIs($route);
	}

	$attributes = $attributes->merge(
		(bool) config('dashboard.config.pwa_mode') ? ['wire:navigate' => true] : []
	);
@endphp

<flux:sidebar.item
	:icon="$icon"
	:href="$href"
	:current="$current"
	:attributes="$attributes"
>
	{{ $slot }}
</flux:sidebar.item>
