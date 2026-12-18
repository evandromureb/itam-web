<?php

use App\Models\User;
use App\Notifications\EmailConfirmationOtpNotification;
use App\Notifications\LoginOtpNotification;
use App\Support\LoginOtp;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['dashboard.otp.enabled' => true]);
    Notification::fake();
});

function startOtpChallenge(User $user): string
{
    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('login.otp'));

    return lastOtpCode($user);
}

function lastOtpCode(User $user): string
{
    $code = '';
    $notificationClass = $user->hasVerifiedEmail() ? LoginOtpNotification::class : EmailConfirmationOtpNotification::class;

    Notification::assertSentTo($user, $notificationClass, function (LoginOtpNotification|EmailConfirmationOtpNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    return $code;
}

test('valid credentials send an otp code instead of signing in', function (): void {
    $user = User::factory()->create();

    $code = startOtpChallenge($user);

    expect($code)->toMatch('/^\d{6}$/');
    $this->assertGuest();
});

test('otp screen can be rendered during a pending sign in', function (): void {
    startOtpChallenge(User::factory()->create());

    $this->get(route('login.otp'))
        ->assertOk()
        ->assertSee('data-auth-layout', false)
        ->assertSee('data-flux-otp', false);
});

test('otp screen redirects to login without a pending sign in', function (): void {
    $this->get(route('login.otp'))->assertRedirect(route('login'));
});

test('a valid code completes the sign in', function (): void {
    $user = User::factory()->create();
    $code = startOtpChallenge($user);

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('verifying otp marks an unverified email as verified', function (): void {
    Event::fake([Verified::class]);
    $user = User::factory()->unverified()->create();
    $code = startOtpChallenge($user);

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('a code can only be used once', function (): void {
    $user = User::factory()->create();
    $code = startOtpChallenge($user);

    Livewire::test('pages::auth.otp')->set('code', $code)->call('verify');
    auth()->logout();

    expect(resolve(LoginOtp::class)->verify($user, $code))->toBeFalse();
});

test('an invalid code is rejected', function (): void {
    $user = User::factory()->create();
    $code = startOtpChallenge($user);
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    Livewire::test('pages::auth.otp')
        ->set('code', $wrongCode)
        ->call('verify')
        ->assertHasErrors('code');

    $this->assertGuest();
});

test('the code must have the configured number of digits', function (): void {
    startOtpChallenge(User::factory()->create());

    Livewire::test('pages::auth.otp')
        ->set('code', '12ab')
        ->call('verify')
        ->assertHasErrors(['code' => 'digits']);
});

test('otp verification is throttled after too many wrong codes', function (): void {
    $user = User::factory()->create();
    $code = startOtpChallenge($user);
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    $component = Livewire::test('pages::auth.otp');

    foreach (range(1, 5) as $attempt) {
        $component->set('code', $wrongCode)->call('verify');
    }

    $component->set('code', $code)
        ->call('verify')
        ->assertHasErrors('code')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('a new code can be requested once per minute', function (): void {
    $user = User::factory()->create();
    startOtpChallenge($user);

    Livewire::test('pages::auth.otp')
        ->call('resend')
        ->assertHasNoErrors()
        ->assertSet('status', __('A new code has been sent to your email.'))
        ->call('resend')
        ->assertHasErrors('code');

    Notification::assertSentToTimes($user, LoginOtpNotification::class, 2);
});

test('an expired code does not complete the sign in', function (): void {
    $user = User::factory()->create();
    $code = startOtpChallenge($user);

    $this->travel(config('dashboard.otp.expires_in'))->minutes();
    $this->travel(1)->second();

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasErrors('code')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('the number of codes that can be requested during a sign in is limited', function (): void {
    $user = User::factory()->create();
    startOtpChallenge($user);

    $component = Livewire::test('pages::auth.otp');
    $interval = $component->instance()::RESEND_INTERVAL_SECONDS;

    foreach (range(1, $component->instance()::RESEND_MAX_ATTEMPTS) as $attempt) {
        $component->call('resend')->assertHasNoErrors();
        $this->travel($interval + 1)->seconds();
    }

    $component->call('resend')->assertHasErrors('code');

    Notification::assertSentToTimes($user, LoginOtpNotification::class, $component->instance()::RESEND_MAX_ATTEMPTS + 1);
});
