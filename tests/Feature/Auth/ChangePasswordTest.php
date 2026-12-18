<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('change password requires a recent password confirmation', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.change'))
        ->assertRedirect(route('password.confirm'));
});

test('change password screen can be rendered after confirming the password', function (): void {
    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('password.change'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('password can be changed', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('passwordChanged', true)
        ->assertSet('password', '');

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('new password must be confirmed', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'different')
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'confirmed']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
