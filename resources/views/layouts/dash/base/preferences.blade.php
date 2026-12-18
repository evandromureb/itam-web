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

@auth
	<script>
		window.ItamUserPreferences = {
			sync(key, marker, value) {
				if (value === null) {
					localStorage.removeItem(marker);

					return false;
				}

				if (localStorage.getItem(marker) === value) {
					return false;
				}

				localStorage.setItem(key, value);
				localStorage.setItem(marker, value);

				return true;
			},
			apply({ theme, sidebarCollapsed }) {
				try {
					if (this.sync('flux.appearance', 'itam.user-theme', theme) && window.Flux) {
						window.Flux.appearance = theme;
					}

					this.sync('flux-sidebar-collapsed-desktop', 'itam.user-sidebar', sidebarCollapsed === null ? null : String(sidebarCollapsed));
				} catch {}
			},
		};

		window.ItamUserPreferences.apply(@js([
			'theme' => auth()->user()->settings->theme,
			'sidebarCollapsed' => auth()->user()->settings->sidebar_collapsed,
		]));
	</script>
@endauth
