<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('guests are redirected to login when accessing change password', function (): void {
    $this->get(route('password.change'))
        ->assertRedirect(route('login'));
});

test('change password screen can be rendered directly without prior password confirmation', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.change'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('changing the password logs the user out and requires a new sign in', function (): void {
    $user = User::factory()->create();
    $this->withSession(['secret' => 'value']);
    $sessionId = session()->getId();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(Hash::check(strongPassword(), $user->fresh()->password))->toBeTrue()
        ->and(session()->getId())->not->toBe($sessionId)
        ->and(session('secret'))->toBeNull()
        ->and(session('status'))->toBe(__('Your password has been changed. Please sign in again with your new password.'));
});

test('the user can sign in with the new password after changing it', function (): void {
    config(['dashboard.otp.enabled' => false]);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword');

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email');

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', strongPassword())
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('new password must be confirmed', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', 'different')
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'confirmed']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('changing the password requires the correct current password', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'wrong-password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasErrors('current_password')
        ->assertNoRedirect();

    $this->assertAuthenticatedAs($user);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('the new password must be different from the current one', function (): void {
    $user = User::factory()->create(['password' => strongPassword()]);

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', strongPassword())
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'different']);
});

test('changing the password is throttled after too many wrong current passwords', function (): void {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'wrong-password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword());

    foreach (range(1, $component->instance()::MAX_ATTEMPTS) as $attempt) {
        $component->call('updatePassword');
    }

    $component->set('current_password', 'password')
        ->call('updatePassword')
        ->assertHasErrors('current_password')
        ->assertNoRedirect();

    $this->assertAuthenticatedAs($user);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('changing the password rotates the remember token', function (): void {
    $user = User::factory()->create();
    $previousRememberToken = $user->remember_token;

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect($user->fresh()->remember_token)->not->toBe($previousRememberToken);
});

test('sessions started before a password change are terminated', function (): void {
    $user = User::factory()->create();
    $previousPasswordHash = Auth::guard('web')->hashPasswordForCookie($user->password);

    $user->forceFill(['password' => strongPassword()])->save();

    $this->actingAs($user)
        ->withSession(['password_hash_web' => $previousPasswordHash])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
