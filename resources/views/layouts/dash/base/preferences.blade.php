@php
	$settings = \App\Models\SystemSetting::currentOrNull();
@endphp

@if ($settings?->favicon_path)
	<link rel="icon" href="{{ Storage::disk('settings')->url($settings->favicon_path) }}">
@endif

@if ($settings)
	<script>
		try {
			if (localStorage.getItem('itam.user-defaults') === null) {
				if (localStorage.getItem('flux.appearance') === null && @js($settings->default_theme) !== 'system') {
					localStorage.setItem('flux.appearance', @js($settings->default_theme));
				}

				if (localStorage.getItem('flux-sidebar-collapsed-desktop') === null) {
					localStorage.setItem('flux-sidebar-collapsed-desktop', @js($settings->sidebar_collapsed_default ? 'true' : 'false'));
				}

				localStorage.setItem('itam.user-defaults', '1');
			}
		} catch {}
	</script>
@endif
