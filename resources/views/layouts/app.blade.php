
@php
	$boxed = config('dashboard.config.layout_boxed');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<x-layouts::dash.base.head :title="$title ?? null" />
	<body class="min-h-screen bg-white dark:bg-zinc-800 antialiased @if($boxed) container mx-auto @endif">
		<x-layouts::dash.sidebar._sidebar />
		<x-layouts::dash.header._header />
		<flux:main :data-content-centralizer="config('dashboard.config.content_centralizer') ? true : null">
			{{ $slot }}
		</flux:main>
		<flux:toast position="top end" />
		<x-layouts::dash.base.script />
	</body>
</html>
