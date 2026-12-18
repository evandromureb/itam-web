<?php

use Livewire\Component;

return new class extends Component
{
    //
};
?>

<div class="space-y-4">
	DASHBOARD
	<div class="grid grid-cols-12 gap-4 ">

		<flux:card size="xs" body="separated" class="col-span-12 md:col-span-6 md:col-start-4">
			<flux:card.header>
				<flux:card.heading>xs</flux:card.heading>
				<flux:card.actions>
					<flux:button size="sm">Edit</flux:button>
				</flux:card.actions>
			</flux:card.header>
			<flux:card.body>
				<flux:text>Compact, for dense lists and sidebars.</flux:text>
			</flux:card.body>
		</flux:card>

	</div>

	<div class="grid grid-cols-12 gap-4 ">

		<flux:card size="xs" body="separated" class="col-span-12 md:col-span-6">
			<flux:card.header>
				<flux:card.heading>xs</flux:card.heading>
				<flux:card.actions>
					<flux:button size="sm">Edit</flux:button>
				</flux:card.actions>
			</flux:card.header>
			<flux:card.body>
				<flux:text>Compact, for dense lists and sidebars.</flux:text>
			</flux:card.body>
		</flux:card>

		<flux:card size="xs" body="separated" class="col-span-12 md:col-span-6">
			<flux:card.header>
				<flux:card.heading>xs</flux:card.heading>
				<flux:card.actions>
					<flux:button size="sm">Edit</flux:button>
				</flux:card.actions>
			</flux:card.header>
			<flux:card.body>
				<flux:text>Compact, for dense lists and sidebars.</flux:text>
			</flux:card.body>
		</flux:card>

	</div>

</div>
