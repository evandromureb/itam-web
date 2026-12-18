<?php

use App\Models\User;
use App\Notifications\EmailConfirmationOtpNotification;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
});

test('users with an unconfirmed email can not access protected areas', function (string $routeName): void {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('login.otp'));

    $this->assertGuest();
    Notification::assertSentTo($user, EmailConfirmationOtpNotification::class);
})->with(['dashboard', 'app1', 'password.confirm', 'password.change']);

test('the confirmation code sent on protected access confirms the email', function (): void {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login.otp'));

    $code = '';

    Notification::assertSentTo($user, EmailConfirmationOtpNotification::class, function (EmailConfirmationOtpNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('signing in with an unconfirmed email sends an email confirmation code', function (): void {
    config(['dashboard.otp.enabled' => false]);
    $user = User::factory()->unverified()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('login.otp'));

    $this->assertGuest();
    Notification::assertSentTo($user, EmailConfirmationOtpNotification::class);
    Notification::assertNotSentTo($user, LoginOtpNotification::class);
});

test('users with a confirmed email receive an access code instead of a confirmation code', function (): void {
    $user = User::factory()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('login.otp'));

    Notification::assertSentTo($user, LoginOtpNotification::class);
    Notification::assertNotSentTo($user, EmailConfirmationOtpNotification::class);
});

test('changing the email address requires a new confirmation', function (): void {
    $user = User::factory()->create();

    $user->update(['email' => 'new-address@example.com']);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login.otp'));

    Notification::assertSentTo($user, EmailConfirmationOtpNotification::class);
});

test('there is no separate email verification screen', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get('/verify-email')
        ->assertNotFound();
});
