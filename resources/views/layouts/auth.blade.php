@php
	$page = template()->currentPage();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="robots" content="noindex">

		<title>{{ $title ?? __($page['title'] ?? config('app.name')) }}</title>
		<link rel="preconnect" href="https://fonts.bunny.net">
		<link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

		@vite(['resources/css/app.css', 'resources/js/app.js'])

		@fluxAppearance
		@livewireStyles
	</head>
	<body class="flex min-h-screen flex-col bg-zinc-50 p-6 antialiased sm:p-10 dark:bg-zinc-950" data-auth-layout>
		<div class="flex items-center justify-end">
			<flux:dropdown x-data align="end">
				<flux:button variant="subtle" square aria-label="{{ __('Preferred color scheme') }}">
					<flux:icon.sun x-show="$flux.appearance === 'light'" variant="mini" class="text-zinc-500 dark:text-white" />
					<flux:icon.moon x-show="$flux.appearance === 'dark'" variant="mini" class="text-zinc-500 dark:text-white" />
				</flux:button>

				<flux:menu>
					<flux:menu.item icon="sun" x-on:click="$flux.appearance = 'light'">{{ __('Light') }}</flux:menu.item>
					<flux:menu.item icon="moon" x-on:click="$flux.appearance = 'dark'">{{ __('Dark') }}</flux:menu.item>
				</flux:menu>
			</flux:dropdown>
		</div>

		<main class="flex flex-1 items-center justify-center py-10">
			<div class="w-full max-w-md space-y-6">
				<div class="flex items-center justify-center gap-2 text-lg font-medium text-zinc-800 dark:text-white">
					<span class="flex size-9 items-center justify-center rounded-lg bg-zinc-900 dark:bg-white/10">
						<flux:icon.cube variant="mini" class="text-white" />
					</span>
					{{ config('app.name') }}
				</div>

				<flux:card class="space-y-6">
					<header class="space-y-2 text-center">
						<flux:heading size="xl" level="1">{{ __($page['heading']) }}</flux:heading>
						@if ($page['description'])
							<flux:subheading>{{ __($page['description']) }}</flux:subheading>
						@endif
					</header>

					@if (session('status'))
						<flux:callout variant="success" icon="check-circle" :heading="session('status')" role="status" />
					@endif

					{{ $slot }}
				</flux:card>
			</div>
		</main>

		<footer class="text-center text-xs text-zinc-500 dark:text-zinc-400">
			&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
		</footer>

		@livewireScripts
		@fluxScripts
	</body>
</html>
