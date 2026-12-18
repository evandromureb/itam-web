@php
	$pwaMode = (bool) config('dashboard.config.pwa_mode');
	$settings = \App\Models\SystemSetting::currentOrNull();
	$logo = $settings?->logo_path ? Storage::disk('settings')->url($settings->logo_path) : null;
	$logoDark = $logo && $settings->logo_dark_path ? Storage::disk('settings')->url($settings->logo_dark_path) : null;

	$brandAttributes = new \Illuminate\View\ComponentAttributeBag(
		$pwaMode ? ['wire:navigate' => true] : []
	);
@endphp

<flux:sidebar.header>
	<flux:sidebar.brand
		href="{{ route('dashboard') }}"
		:logo="$logo"
		:logo:dark="$logoDark"
		:name="config('app.name')"
		:attributes="$brandAttributes"
	>
		<flux:icon.cube variant="mini" class="text-zinc-800 dark:text-white" />
	</flux:sidebar.brand>
	<flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
</flux:sidebar.header>
