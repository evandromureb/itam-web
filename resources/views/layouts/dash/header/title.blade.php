@props([
	'heading' => null,
	'description' => null,
])

@php
	$page = template()->currentPage();
	$heading ??= $page['heading'];
	$description ??= $page['description'];
@endphp

<div class="hidden min-w-0 flex-col gap-0.5 lg:flex">
	<flux:heading size="lg" level="3">{{ $heading }}</flux:heading>

	@if (filled($description))
		<flux:text size="sm" class="truncate text-zinc-500 dark:text-zinc-400">
			{{ $description }}
		</flux:text>
	@endif
</div>
