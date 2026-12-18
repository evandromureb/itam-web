<flux:header class="min-h-14 border-b border-zinc-200 lg:min-h-20 lg:py-3 dark:border-zinc-700">
	<flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
	<x-layouts::dash.header.title />
	<flux:spacer />
	<flux:dropdown x-data align="end">
		<flux:button variant="subtle" square class="group" aria-label="Preferred color scheme">
			<flux:icon.sun x-show="$flux.appearance === 'light'" variant="mini" class="text-zinc-500 dark:text-white" />
			<flux:icon.moon x-show="$flux.appearance === 'dark'" variant="mini" class="text-zinc-500 dark:text-white" />
		</flux:button>

		<flux:menu>
			<flux:menu.item icon="sun" x-on:click="$flux.appearance = 'light'">Light</flux:menu.item>
			<flux:menu.item icon="moon" x-on:click="$flux.appearance = 'dark'">Dark</flux:menu.item>
		</flux:menu>
	</flux:dropdown>
	<flux:navbar class="ms-2 me-1">
		<flux:navbar.item icon="question-mark-circle" href="#" label="Help" aria-label="Help" />
	</flux:navbar>
	<x-layouts::dash.header.notifications />
	<flux:dropdown position="bottom" align="end">
		<flux:profile :initials="auth()->user()?->initials()" circle :chevron="false" aria-label="Account menu" />
		<flux:menu>
			<flux:menu.item icon="user">Profile</flux:menu.item>
			<flux:menu.item icon="cog-6-tooth" :href="route('preferences')" wire:navigate>{{ __('Preferências') }}</flux:menu.item>
			<flux:menu.item icon="key" :href="route('password.change')" wire:navigate>{{ __('Change password') }}</flux:menu.item>
			<flux:menu.separator />
			<flux:menu.item icon="arrow-right-start-on-rectangle" :href="route('logout')" wire:navigate>Logout</flux:menu.item>
		</flux:menu>
	</flux:dropdown>

</flux:header>
