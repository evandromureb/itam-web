<?php

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSetting;
use Livewire\Livewire;

test('user settings inherit system defaults when empty', function (): void {
    SystemSetting::current()->update(['default_theme' => 'dark', 'records_per_page' => 25]);
    $user = User::factory()->create();

    expect($user->setting('theme'))->toBe('dark')
        ->and($user->setting('records_per_page'))->toBe(25)
        ->and(UserSetting::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('user settings override system defaults', function (): void {
    $user = User::factory()->withSettings(['theme' => 'light', 'layout_boxed' => true])->create();

    expect($user->fresh()->setting('theme'))->toBe('light')
        ->and($user->fresh()->setting('layout_boxed'))->toBeTrue();
});

test('preferences screen can be rendered', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('preferences'))
        ->assertOk();
});

test('users can save and reset their preferences', function (): void {
    config(['dashboard.otp.enabled' => false]);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::preferences')
        ->set('theme', 'dark')
        ->set('layout_boxed', '1')
        ->set('records_per_page', '50')
        ->set('timezone', 'UTC')
        ->set('two_factor_enabled', true)
        ->call('save')
        ->assertHasNoErrors();

    $settings = $user->fresh()->settings;

    expect($settings->theme)->toBe('dark')
        ->and($settings->layout_boxed)->toBeTrue()
        ->and($settings->records_per_page)->toBe(50)
        ->and($settings->timezone)->toBe('UTC')
        ->and($user->fresh()->two_factor_enabled)->toBeTrue();

    Livewire::actingAs($user->fresh())
        ->test('pages::preferences')
        ->set('theme', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->fresh()->settings->theme)->toBeNull()
        ->and(UserSetting::query()->count())->toBe(1);
});

test('preferences reject invalid values', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::preferences')
        ->set('theme', 'neon')
        ->set('records_per_page', '7')
        ->set('timezone', 'Mars/Base')
        ->call('save')
        ->assertHasErrors(['theme', 'records_per_page', 'timezone']);
});

test('two factor preference is ignored when otp is enforced by the system', function (): void {
    config(['dashboard.otp.enabled' => true]);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::preferences')
        ->set('two_factor_enabled', true)
        ->call('save');

    expect($user->fresh()->two_factor_enabled)->toBeFalse();
});

test('user layout preferences are applied to the dashboard config', function (): void {
    $user = User::factory()->withSettings(['layout_boxed' => true])->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    expect(config('dashboard.config.layout_boxed'))->toBeTrue();
});

test('every user gets a settings record on creation', function (): void {
    $user = User::query()->create([
        'name' => 'Maria Silva',
        'email' => 'maria@example.com',
        'password' => strongPassword(),
    ]);

    expect(UserSetting::query()->where('user_id', $user->id)->exists())->toBeTrue();
});
