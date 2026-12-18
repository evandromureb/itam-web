<?php

use App\Models\User;
use App\Notifications\EmailConfirmationOtpNotification;
use App\Notifications\LoginOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $overrides
 */
function registrationForm(array $overrides = []): Testable
{
    $component = Livewire::test('pages::auth.register');

    $fields = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'email_confirmation' => 'test@example.com',
        'password' => strongPassword(),
        'password_confirmation' => strongPassword(),
        'accept_terms' => true,
        'accept_privacy' => true,
        ...$overrides,
    ];

    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

test('registration screen can be rendered', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-auth-layout', false);
});

test('new users can register, receive an email confirmation otp code, and confirm their email', function (): void {
    Notification::fake();
    Event::fake([Verified::class]);

    registrationForm()
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('login.otp'));

    $user = User::query()->where('email', 'test@example.com')->sole();

    expect($user->hasVerifiedEmail())->toBeFalse();
    $this->assertGuest();

    $code = '';

    Notification::assertSentTo($user, EmailConfirmationOtpNotification::class, function (EmailConfirmationOtpNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });
    Notification::assertNotSentTo($user, LoginOtpNotification::class);

    Livewire::test('pages::auth.otp')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
    Notification::assertSentToTimes($user, EmailConfirmationOtpNotification::class, 1);
});

test('registered passwords are stored hashed', function (): void {
    Notification::fake();

    registrationForm()->call('register')->assertHasNoErrors();

    $storedPassword = User::query()->where('email', 'test@example.com')->value('password');

    expect($storedPassword)->not->toBe(strongPassword())
        ->and(password_get_info($storedPassword)['algo'])->not->toBeNull();
});

test('registration requires email confirmation and accepting terms and privacy policy', function (): void {
    Livewire::test('pages::auth.register')
        ->set('email', 'new@example.com')
        ->set('email_confirmation', 'other@example.com')
        ->set('password', strongPassword())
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

    registrationForm(['email' => 'taken@example.com', 'email_confirmation' => 'taken@example.com'])
        ->call('register')
        ->assertHasErrors(['email' => 'unique']);

    $this->assertGuest();
});

test('registration accepts full names', function (string $name, string $storedName): void {
    Notification::fake();

    registrationForm(['name' => $name])
        ->call('register')
        ->assertHasNoErrors();

    expect(User::query()->where('email', 'test@example.com')->value('name'))->toBe($storedName);
})->with([
    'first and last name' => ['Maria Silva', 'Maria Silva'],
    'compound name with particles' => ['Maria da Conceição dos Santos', 'Maria da Conceição dos Santos'],
    'apostrophe and hyphen' => ["Jean-Luc O'Neil", "Jean-Luc O'Neil"],
    'extra whitespace is normalized' => ["  João \t  Pedro   Souza  ", 'João Pedro Souza'],
]);

test('registration rejects names without a first and last name', function (string $name): void {
    registrationForm(['name' => $name])
        ->call('register')
        ->assertHasErrors('name');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
})->with([
    'single name' => ['Maria'],
    'only spaces' => ['     '],
    'single name surrounded by spaces' => ['   Maria   '],
    'last name is only a particle' => ['Maria da'],
    'one letter last name' => ['Maria S'],
    'digits' => ['Maria Silva2'],
    'symbols' => ['Maria @Silva'],
]);

test('registration enforces the password policy', function (string $password): void {
    registrationForm(['password' => $password, 'password_confirmation' => $password])
        ->call('register')
        ->assertHasErrors('password');

    $this->assertGuest();
})->with([
    'shorter than 10 characters' => ['Kp9!vTz#2'],
    'longer than 64 characters' => [str_repeat('Kp9!vTz#2q', 7)],
    'without uppercase letters' => ['kp9!vtz#2qlm'],
    'without lowercase letters' => ['KP9!VTZ#2QLM'],
    'without numbers' => ['Kpx!vTz#yqLm'],
    'without symbols' => ['Kp9xvTz12qLm'],
    'without letters' => ['1234567890!@#'],
]);

test('registration rejects compromised passwords', function (): void {
    $suffix = substr(strtoupper(sha1(strongPassword())), 5);

    $this->fakePwnedPasswordsResponse(Http::response("0018A45C4D1DEF81644B54AB7F969B88D65:1\n{$suffix}:42"));

    registrationForm()
        ->call('register')
        ->assertHasErrors('password');

    $this->assertGuest();
});

test('registration fails closed when the compromised password check is unavailable', function (): void {
    $this->fakePwnedPasswordsResponse(Http::response('', 503));

    registrationForm()
        ->call('register')
        ->assertHasErrors(['password' => __('We could not verify the security of this password right now. Please try again in a few minutes.')]);

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('registration is throttled after too many attempts from the same ip', function (): void {
    $component = registrationForm(['name' => 'Maria']);

    foreach (range(1, $component->instance()::MAX_ATTEMPTS) as $attempt) {
        $component->call('register');
    }

    $component->set('name', 'Maria Silva')
        ->call('register')
        ->assertHasErrors('email');

    expect($component->errors()->first('email'))->toStartWith(lockoutMessagePrefix());
    $this->assertGuest();
});

test('the number of accounts created from the same ip is limited', function (): void {
    Notification::fake();
    $maxAccounts = registrationForm()->instance()::ACCOUNTS_MAX_ATTEMPTS;

    foreach (range(1, $maxAccounts) as $index) {
        registrationForm(['email' => "user{$index}@example.com", 'email_confirmation' => "user{$index}@example.com"])
            ->call('register')
            ->assertHasNoErrors();
    }

    registrationForm(['email' => 'one-more@example.com', 'email_confirmation' => 'one-more@example.com'])
        ->call('register')
        ->assertHasErrors('email');

    expect(User::query()->count())->toBe($maxAccounts);
});

test('after confirming the email a new user lands on the dashboard even with a previously intended url', function (): void {
    Notification::fake();

    $this->get(route('password.change'))->assertRedirect(route('login'));

    registrationForm()->call('register')->assertRedirect(route('login.otp'));

    $user = User::query()->where('email', 'test@example.com')->sole();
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
});
