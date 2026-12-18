<?php

use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['dashboard.otp.enabled' => false]);
});

test('login screen uses the auth layout instead of the dashboard layout', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-auth-layout', false)
        ->assertDontSee('<ui-sidebar', false)
        ->assertSee('<title>'.__('Sign in').'</title>', false);
});

test('users can authenticate with email and password', function (): void {
    $user = User::factory()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users are redirected to the intended url after login', function (): void {
    $user = User::factory()->create();

    $this->get(route('app1'))->assertRedirect(route('login'));

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('app1'));
});

test('users can not authenticate with an invalid password', function (): void {
    $user = User::factory()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('login is validated', function (): void {
    Livewire::test('pages::auth.login')
        ->set('email', 'not-an-email')
        ->call('login')
        ->assertHasErrors(['email' => 'email', 'password' => 'required']);
});

test('login is throttled after too many failed attempts', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    foreach (range(1, 5) as $attempt) {
        $component->call('login');
    }

    $component->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('authenticated users are redirected away from guest pages', function (string $routeName): void {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertRedirect(route('dashboard'));
})->with(['login', 'register', 'password.request']);
