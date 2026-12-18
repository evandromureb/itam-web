@php
	$statusCode = trim($__env->yieldContent('code', '500'));
	$pageTitle = trim($__env->yieldContent('title', __('Error')));
	$heading = trim($__env->yieldContent('heading', $pageTitle));
	$message = trim($__env->yieldContent('message', __('An unexpected error occurred while processing your request.')));
	$tone = trim($__env->yieldContent('tone', 'zinc'));

	$badgeClasses = match ($tone) {
		'red' => 'bg-red-100 text-red-700 ring-red-600/15 dark:bg-red-500/15 dark:text-red-400 dark:ring-red-400/20',
		'amber' => 'bg-amber-100 text-amber-800 ring-amber-600/15 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-400/20',
		default => 'bg-zinc-100 text-zinc-700 ring-zinc-600/15 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-400/20',
	};

	$homeUrl = '/';
	if (\Illuminate\Support\Facades\Route::has('dashboard')) {
		$homeUrl = route('dashboard');
	} elseif (\Illuminate\Support\Facades\Route::has('login')) {
		$homeUrl = route('login');
	}
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="robots" content="noindex">

		<title>{{ $statusCode }} — {{ $pageTitle }} | {{ config('app.name') }}</title>
		<link rel="preconnect" href="https://fonts.bunny.net">
		<link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

		@vite(['resources/css/app.css', 'resources/js/app.js'])

		@fluxAppearance
	</head>
	<body class="flex min-h-screen flex-col bg-zinc-50 p-6 antialiased sm:p-10 dark:bg-zinc-950" data-error-layout data-error-code="{{ $statusCode }}">
		<header class="flex items-center justify-between">
			<a href="{{ $homeUrl }}" class="inline-flex items-center gap-2 text-sm font-medium text-zinc-800 transition hover:opacity-80 dark:text-white">
				<span class="flex size-8 items-center justify-center rounded-lg bg-zinc-900 dark:bg-white/10">
					<flux:icon.cube variant="mini" class="text-white" />
				</span>
				<span>{{ config('app.name') }}</span>
			</a>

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
		</header>

		<main class="flex flex-1 items-center justify-center py-10">
			<div class="w-full max-w-lg">
				<flux:card class="space-y-6 p-6 text-center sm:p-8">
					<div class="flex flex-col items-center gap-4">
						<span class="inline-flex items-center gap-2 rounded-full px-3.5 py-1 text-xs font-semibold tracking-wide ring-1 ring-inset {{ $badgeClasses }}">
							@hasSection('icon')
								@yield('icon')
							@else
								<flux:icon.exclamation-triangle variant="micro" />
							@endif
							<span>{{ __('Error') }} {{ $statusCode }}</span>
						</span>

						<p class="text-5xl font-semibold tracking-tight text-zinc-900 sm:text-6xl dark:text-white" aria-hidden="true">
							{{ $statusCode }}
						</p>
					</div>

					<div class="space-y-2">
						<flux:heading size="xl" level="1">{{ $heading }}</flux:heading>
						<flux:text class="mx-auto max-w-md text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
							{{ $message }}
						</flux:text>
					</div>

					<div class="flex flex-col items-center justify-center gap-3 pt-2 sm:flex-row">
						@hasSection('actions')
							@yield('actions')
						@else
							<flux:button variant="primary" href="{{ $homeUrl }}" icon="home">
								{{ __('Back to home') }}
							</flux:button>
						@endif
					</div>
				</flux:card>
			</div>
		</main>

		<footer class="text-center text-xs text-zinc-500 dark:text-zinc-400">
			&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
		</footer>

		@fluxScripts
	</body>
</html>
