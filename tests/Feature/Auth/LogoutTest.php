<?php

use App\Models\User;
use Livewire\Livewire;

test('logout screen can be rendered for authenticated users', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('logout'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('guests can not access the logout screen', function (): void {
    $this->get(route('logout'))->assertRedirect(route('login'));
});

test('users can log out', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::auth.logout')
        ->call('logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
