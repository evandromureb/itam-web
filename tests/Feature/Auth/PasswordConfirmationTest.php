<?php

use App\Models\User;
use Livewire\Livewire;

test('confirm password screen can be rendered', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('password can be confirmed', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::auth.confirm-password')
        ->set('password', 'password')
        ->call('confirmPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    expect(session('auth.password_confirmed_at'))->not->toBeNull();
});

test('password is not confirmed with an invalid password', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::auth.confirm-password')
        ->set('password', 'wrong-password')
        ->call('confirmPassword')
        ->assertHasErrors('password')
        ->assertNoRedirect();

    expect(session('auth.password_confirmed_at'))->toBeNull();
});

test('password confirmation is throttled after too many failed attempts', function (): void {
    $component = Livewire::actingAs(User::factory()->create())
        ->test('pages::auth.confirm-password')
        ->set('password', 'wrong-password');

    foreach (range(1, 5) as $attempt) {
        $component->call('confirmPassword');
    }

    $component->set('password', 'password')
        ->call('confirmPassword')
        ->assertHasErrors('password')
        ->assertNoRedirect();
});
