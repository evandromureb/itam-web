<?php

use App\Models\User;
use App\Support\OneTimeCode;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['dashboard.otp.enabled' => false]);
});

test('users receive a ulid on creation', function (): void {
    $user = User::factory()->create();

    expect($user->ulid)->toBeString()->toHaveLength(26)
        ->and($user->getKeyType())->toBe('int');
});

test('locked users cannot sign in', function (): void {
    $user = User::factory()->locked()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors(['email' => __('This account is locked. Please contact the administrator.')]);

    $this->assertGuest();
});

test('a locked user with an active session is signed out', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $user->forceFill(['locked_user' => true])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('a locked user cannot complete a pending otp challenge', function (): void {
    config(['dashboard.otp.enabled' => true]);
    Notification::fake();
    $user = User::factory()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('login.otp'));

    $user->forceFill(['locked_user' => true])->save();

    Livewire::test('pages::auth.otp')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users flagged to change the password are redirected until they do', function (): void {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.change'));
    $this->actingAs($user)->get(route('password.change'))->assertOk();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect($user->fresh()->force_password_change)->toBeFalse();
});

test('changing the password stores only hashes of previous passwords', function (): void {
    $user = User::factory()->create();
    $this->travel(-1)->days();
    $user->forceFill(['password_changed_at' => now()])->save();
    $this->travelBack();

    $user->forceFill(['password' => strongPassword()])->save();
    $user->refresh();

    expect($user->old_passwords)->toHaveCount(1)
        ->and($user->old_passwords[0])->not->toBe('password')
        ->and(password_verify('password', $user->old_passwords[0]))->toBeTrue()
        ->and($user->password_changed_at->isToday())->toBeTrue()
        ->and($user->toArray())->not->toHaveKeys(['old_passwords', 'otp_code']);
});

test('the password history keeps only the configured number of entries', function (): void {
    $user = User::factory()->create();

    foreach (range(1, User::PASSWORD_HISTORY_LIMIT + 2) as $index) {
        $user->forceFill(['password' => strongPassword().$index])->save();
    }

    expect($user->fresh()->old_passwords)->toHaveCount(User::PASSWORD_HISTORY_LIMIT);
});

test('a recently used password cannot be reused', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['password' => strongPassword()])->save();
    $user->forceFill(['password' => strongPassword().'x'])->save();

    Livewire::actingAs($user)
        ->test('pages::auth.change-password')
        ->set('current_password', strongPassword().'x')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasErrors(['password' => __('This password was used recently. Choose a different one.')]);
});

test('signing in records the last login and activity', function (): void {
    $user = User::factory()->create();

    Livewire::withHeaders(['REMOTE_ADDR' => '2001:db8::1'])
        ->test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login');

    $user->refresh();

    expect($user->last_login_at)->not->toBeNull()
        ->and($user->last_activity_at)->not->toBeNull()
        ->and($user->last_login_ip)->toBeString();
});

test('ipv6 addresses are stored as last login ip', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['last_login_ip' => '2001:0db8:85a3:0000:0000:8a2e:0370:7334'])->save();

    expect($user->fresh()->last_login_ip)->toBe('2001:0db8:85a3:0000:0000:8a2e:0370:7334');
});

test('activity is recorded at most once per minute', function (): void {
    $user = User::factory()->create(['last_activity_at' => now()->subMinutes(5)]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $firstActivity = $user->fresh()->last_activity_at;

    $this->travel(30)->seconds();
    $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();

    expect($firstActivity->isToday())->toBeTrue()
        ->and($user->fresh()->last_activity_at->equalTo($firstActivity))->toBeTrue();
});

test('users with two factor enabled must confirm an otp when it is not enforced globally', function (): void {
    Notification::fake();
    $user = User::factory()->withTwoFactor()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('login.otp'));

    $this->assertGuest();
});

test('otp codes are stored as hashes on the user', function (): void {
    $user = User::factory()->create();

    $code = resolve(OneTimeCode::class)->issue($user, 'login');
    $user->refresh();

    expect($user->otp_code)->toBeString()->not->toContain($code)
        ->and($user->otp_created_at)->not->toBeNull();
});
