<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

test('pwa mode adds wire navigate to sidebar links', function (): void {
    config([
        'dashboard.config.pwa_mode' => true,
        'dashboard.config.content_centralizer' => false,
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('wire:navigate', false);
});

test('content centralizer marks main for centered blocks', function (): void {
    config([
        'dashboard.config.pwa_mode' => false,
        'dashboard.config.content_centralizer' => true,
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-content-centralizer', false);
});

test('sidebar sections group items between spacers and omit empty groups', function (): void {
    $sections = template()->sidebarSections([
        [
            'type' => 'item',
            'title' => 'Dashboard',
            'route' => 'dashboard',
        ],
        [
            'type' => 'group',
            'title' => 'Empty Group',
            'items' => [],
        ],
        [
            'type' => 'group',
            'title' => 'Main Group',
            'items' => [
                [
                    'type' => 'drop',
                    'title' => 'APP',
                    'items' => [
                        ['type' => 'drop-item', 'title' => 'App 1'],
                    ],
                ],
            ],
        ],
        [
            'type' => 'spacer',
        ],
        [
            'type' => 'item',
            'title' => 'Settings',
        ],
    ]);

    expect($sections)->toHaveCount(3)
        ->and($sections[0]['type'])->toBe('nav')
        ->and($sections[0]['items'])->toHaveCount(2)
        ->and($sections[0]['items'][1]['title'])->toBe('Main Group')
        ->and($sections[1]['type'])->toBe('spacer')
        ->and($sections[2]['type'])->toBe('nav')
        ->and($sections[2]['items'])->toHaveCount(1);
});

test('document title comes from the dashboard config for the current route', function (): void {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('<title>Dashboard</title>', false);
});

test('document title falls back to the app name for routes without config', function (): void {
    $this->get(route('teste'))
        ->assertOk()
        ->assertSee('<title>'.config('app.name').'</title>', false);
});
