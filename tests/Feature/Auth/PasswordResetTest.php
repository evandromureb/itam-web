<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('forgot password screen can be rendered', function (): void {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('reset password link can be requested', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink')
        ->assertHasNoErrors()
        ->assertSet('status', __('If an account with this email exists, a password reset link has been sent.'));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('requesting a link for an unknown email does not reveal it', function (): void {
    Notification::fake();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', 'unknown@example.com')
        ->call('sendPasswordResetLink')
        ->assertHasNoErrors()
        ->assertSet('status', __('If an account with this email exists, a password reset link has been sent.'));

    Notification::assertNothingSent();
});

test('reset password screen can be rendered from the email link', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee($user->email);

        return true;
    });
});

test('password can be reset with a valid token', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        Livewire::test('pages::auth.reset-password', ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('password is not reset with an invalid token', function (): void {
    $user = User::factory()->create();

    Livewire::test('pages::auth.reset-password', ['token' => 'invalid-token'])
        ->set('email', $user->email)
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('resetPassword')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
