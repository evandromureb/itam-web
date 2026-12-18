@props([
	'heading',
	'icon' => null,
	'expanded' => false,
	'route' => null,
])

@php
	$icon = filled($icon) ? $icon : 'folder';
	$slotContent = $slot->toHtml();
	$routes = array_values(array_filter(Arr::wrap($route)));
	$hasActiveChild = str_contains($slotContent, 'data-current="data-current"')
		|| ($routes !== [] && request()->routeIs(...$routes));
	$isExpanded = $hasActiveChild || (bool) $expanded;
@endphp

<x-layouts::dash.sidebar.group expandable :expanded="$isExpanded" :heading="$heading" :icon="$icon" {{ $attributes }}>
	{!! $slotContent !!}
</x-layouts::dash.sidebar.group>
