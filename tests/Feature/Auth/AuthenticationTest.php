<?php

use App\Models\SystemSetting;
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

test('the lockout message tells how long the user has to wait', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    foreach (range(1, SystemSetting::current()->auth_max_attempts + 1) as $attempt) {
        $component->call('login');
    }

    expect($component->errors()->first('email'))
        ->toStartWith(lockoutMessagePrefix())
        ->toMatch('/\d+/');
});

test('the lockout is lifted after the block window', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    foreach (range(1, SystemSetting::current()->auth_max_attempts) as $attempt) {
        $component->call('login');
    }

    $this->travel(SystemSetting::current()->auth_lockout_seconds + 1)->seconds();

    $component->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));
});

test('repeated lockouts block the user for progressively longer', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');
    $maxAttempts = SystemSetting::current()->auth_max_attempts;
    $decaySeconds = SystemSetting::current()->auth_lockout_seconds;

    foreach (range(1, $maxAttempts) as $attempt) {
        $component->call('login');
    }

    $this->travel($decaySeconds + 1)->seconds();

    foreach (range(1, $maxAttempts) as $attempt) {
        $component->call('login');
    }

    $this->travel($decaySeconds + 1)->seconds();

    $component->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    $this->travel($decaySeconds)->seconds();

    $component->call('login')->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('login is throttled per ip address across different emails', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')->set('password', 'wrong-password');

    foreach (range(1, $component->instance()::IP_MAX_ATTEMPTS) as $attempt) {
        $component->set('email', "unknown{$attempt}@example.com")->call('login');
    }

    $component->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('unknown emails and wrong passwords get the same error message', function (): void {
    $user = User::factory()->create();

    $errorFor = fn (string $email): string => Livewire::test('pages::auth.login')
        ->set('email', $email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->errors()
        ->first('email');

    expect($errorFor('unknown@example.com'))
        ->toBe(__('auth.failed'))
        ->toBe($errorFor($user->email));
});

test('the session is regenerated on login', function (): void {
    $user = User::factory()->create();
    $sessionId = session()->getId();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login');

    expect(session()->getId())->not->toBe($sessionId);
});
