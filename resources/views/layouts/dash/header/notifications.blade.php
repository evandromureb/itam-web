@props([
	'items' => [
		[
			'title' => 'New asset registered',
			'description' => 'MacBook Pro 14" (SN-84920) was assigned to Engineering.',
			'time' => '2m ago',
			'icon' => 'computer-desktop',
			'unread' => true,
			'href' => '#',
		],
		[
			'title' => 'License expiring soon',
			'description' => 'Adobe Creative Cloud renewal is due in 7 days.',
			'time' => '1h ago',
			'icon' => 'exclamation-triangle',
			'unread' => true,
			'href' => '#',
		],
		[
			'title' => 'Backup completed',
			'description' => 'Daily inventory snapshot finished without errors.',
			'time' => 'Yesterday',
			'icon' => 'check-circle',
			'unread' => false,
			'href' => '#',
		],
	],
	'viewAllHref' => '#',
])

@php
	$unreadCount = collect($items)->where('unread', true)->count();
@endphp

<flux:dropdown position="bottom" align="end">
	<flux:button variant="subtle" square class="relative" aria-label="Notifications">
		<flux:icon.bell variant="mini" class="text-zinc-500 dark:text-white" />

		@if ($unreadCount > 0)
			<span class="absolute top-1.5 end-1.5 size-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-zinc-900"></span>
		@endif
	</flux:button>

	<flux:menu class="w-80 sm:w-96">
		<div class="flex items-center justify-between px-2.5 py-2">
			<div class="flex items-center gap-2">
				<flux:heading size="sm">Notifications</flux:heading>

				@if ($unreadCount > 0)
					<flux:badge size="sm" color="zinc">{{ $unreadCount }}</flux:badge>
				@endif
			</div>

			@if ($unreadCount > 0)
				<flux:button variant="ghost" size="xs" class="text-xs">
					Mark all as read
				</flux:button>
			@endif
		</div>

		<flux:menu.separator />

		@forelse ($items as $notification)
			<flux:menu.item :href="$notification['href'] ?? '#'" class="items-start! py-2.5">
				<div class="flex w-full items-start gap-3">
					<div class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
						<flux:icon :icon="$notification['icon'] ?? 'bell'" variant="mini" class="size-4" />
					</div>

					<div class="min-w-0 flex-1">
						<div class="flex items-center justify-between gap-2">
							<span class="truncate text-sm font-medium text-zinc-900 dark:text-white">
								{{ $notification['title'] }}
							</span>

							@if (! empty($notification['unread']))
								<span class="size-2 shrink-0 rounded-full bg-blue-500"></span>
							@endif
						</div>

						@if (filled($notification['description'] ?? null))
							<p class="mt-0.5 line-clamp-2 text-xs font-normal text-zinc-500 dark:text-zinc-400">
								{{ $notification['description'] }}
							</p>
						@endif

						@if (filled($notification['time'] ?? null))
							<span class="mt-1 block text-[11px] font-normal text-zinc-400 dark:text-zinc-500">
								{{ $notification['time'] }}
							</span>
						@endif
					</div>
				</div>
			</flux:menu.item>
		@empty
			<div class="px-3 py-8 text-center">
				<flux:icon.bell-slash class="mx-auto size-6 text-zinc-400" />
				<flux:text size="sm" class="mt-2">No notifications yet.</flux:text>
			</div>
		@endforelse

		<flux:menu.separator />

		<flux:menu.item :href="$viewAllHref" class="justify-center text-center text-xs font-medium">
			View all notifications
		</flux:menu.item>
	</flux:menu>
</flux:dropdown>
