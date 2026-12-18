<?php

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('registration screen can be rendered', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('new users can register, receive an otp code, and verify their email', function (): void {
    Notification::fake();
    Event::fake([Verified::class]);

    Livewire::test('pages::auth.register')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('email_confirmation', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->set('accept_terms', true)
        ->set('accept_privacy', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('login.otp'));

    $user = User::query()->where('email', 'test@example.com')->sole();

    expect($user->hasVerifiedEmail())->toBeFalse();
    $this->assertGuest();

    $code = '';

    Notification::assertSentTo($user, LoginOtpNotification::class, function (LoginOtpNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('registration requires email confirmation and accepting terms and privacy policy', function (): void {
    Livewire::test('pages::auth.register')
        ->set('email', 'new@example.com')
        ->set('email_confirmation', 'other@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'different')
        ->call('register')
        ->assertHasErrors([
            'name' => 'required',
            'email' => 'confirmed',
            'password' => 'confirmed',
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
        ]);

    $this->assertGuest();
});

test('registration rejects an email that is already taken', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::test('pages::auth.register')
        ->set('name', 'Test User')
        ->set('email', 'taken@example.com')
        ->set('email_confirmation', 'taken@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->set('accept_terms', true)
        ->set('accept_privacy', true)
        ->call('register')
        ->assertHasErrors(['email' => 'unique']);

    $this->assertGuest();
});
