@props(['size' => 'size-9'])

@php
	$settings = \App\Models\SystemSetting::currentOrNull();
	$logo = $settings?->logo_path ? Storage::disk('settings')->url($settings->logo_path) : null;
	$logoDark = $settings?->logo_dark_path ? Storage::disk('settings')->url($settings->logo_dark_path) : $logo;
@endphp

@if ($logo)
	<img src="{{ $logo }}" alt="{{ config('app.name') }}" class="h-9 max-w-40 object-contain dark:hidden" />
	<img src="{{ $logoDark }}" alt="{{ config('app.name') }}" class="hidden h-9 max-w-40 object-contain dark:block" />
@else
	<span class="flex {{ $size }} items-center justify-center rounded-lg bg-zinc-900 dark:bg-white/10">
		<flux:icon.cube variant="mini" class="text-white" />
	</span>
@endif
