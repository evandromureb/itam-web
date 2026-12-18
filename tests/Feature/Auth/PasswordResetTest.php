<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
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
            ->set('password', strongPassword())
            ->set('password_confirmation', strongPassword())
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check(strongPassword(), $user->fresh()->password))->toBeTrue();
});

test('password is not reset with an invalid token', function (): void {
    $user = User::factory()->create();

    Livewire::test('pages::auth.reset-password', ['token' => 'invalid-token'])
        ->set('email', $user->email)
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('resetPassword')
        ->assertHasErrors('email')
        ->assertNoRedirect();

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('reset link requests are throttled per email address', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.forgot-password');

    foreach (range(1, $component->instance()::EMAIL_MAX_ATTEMPTS) as $attempt) {
        $component->set('email', $user->email)->call('sendPasswordResetLink')->assertHasNoErrors();
    }

    $component->set('email', $user->email)
        ->call('sendPasswordResetLink')
        ->assertHasErrors('email');
});

test('reset link throttling looks the same for known and unknown emails', function (): void {
    Notification::fake();
    $this->freezeTime();
    $user = User::factory()->create();

    $errorFor = function (string $email): string {
        $component = Livewire::test('pages::auth.forgot-password');

        foreach (range(1, $component->instance()::EMAIL_MAX_ATTEMPTS + 1) as $attempt) {
            $component->set('email', $email)->call('sendPasswordResetLink');
        }

        return $component->errors()->first('email');
    };

    expect($errorFor($user->email))->toBe($errorFor('unknown@example.com'));
});

test('resetting with an unknown email shows the same error as an invalid token', function (): void {
    $user = User::factory()->create();

    $errorFor = fn (string $email): string => Livewire::test('pages::auth.reset-password', ['token' => 'invalid-token'])
        ->set('email', $email)
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('resetPassword')
        ->errors()
        ->first('email');

    expect($errorFor('unknown@example.com'))
        ->toBe(__('passwords.token'))
        ->toBe($errorFor($user->email));
});

test('password reset is throttled after too many failed attempts', function (): void {
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.reset-password', ['token' => 'invalid-token'])
        ->set('email', $user->email)
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword());

    foreach (range(1, $component->instance()::MAX_ATTEMPTS) as $attempt) {
        $component->call('resetPassword');
    }

    $component->call('resetPassword')->assertHasErrors('email');

    expect($component->errors()->first('email'))->toStartWith(lockoutMessagePrefix());
});

test('resetting the password rotates the remember token and terminates existing sessions', function (): void {
    Notification::fake();
    $user = User::factory()->create();
    $previousRememberToken = $user->remember_token;
    $previousPasswordHash = Auth::guard('web')->hashPasswordForCookie($user->password);

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        Livewire::test('pages::auth.reset-password', ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', strongPassword())
            ->set('password_confirmation', strongPassword())
            ->call('resetPassword')
            ->assertHasNoErrors();

        return true;
    });

    expect($user->fresh()->remember_token)->not->toBe($previousRememberToken);

    $this->actingAs($user->fresh())
        ->withSession(['password_hash_web' => $previousPasswordHash])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
});
