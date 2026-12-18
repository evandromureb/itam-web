@php
	$pwaMode = (bool) config('dashboard.config.pwa_mode');

	$brandAttributes = new \Illuminate\View\ComponentAttributeBag(
		$pwaMode ? ['wire:navigate' => true] : []
	);
@endphp

<flux:sidebar.header>
	<flux:sidebar.brand
		href="{{ route('dashboard') }}"
		logo="https://fluxui.dev/img/demos/payments/logo.svg"
		logo:dark="https://fluxui.dev/img/demos/payments/logo-dark.svg"
		name="Arc"
		:attributes="$brandAttributes"
	/>
	<flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
</flux:sidebar.header>
