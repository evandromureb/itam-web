<?php

use App\Models\User;
use App\Models\UserSetting;
use App\Support\OneTimeCode;
use Database\Factories\UserFactory;
use Database\Seeders\UserSeeder;
use Livewire\Livewire;

test('the seeder creates the configured amount of users plus the scenario accounts', function (): void {
    $this->seed(UserSeeder::class);

    $total = UserSeeder::TOTAL_USERS + count(UserSeeder::SCENARIO_ACCOUNTS) + 1;

    expect(User::withTrashed()->count())->toBe($total)
        ->and(UserSetting::query()->count())->toBe($total)
        ->and(User::withTrashed()->whereNull('ulid')->exists())->toBeFalse()
        ->and(User::withTrashed()->where('created_at', '<', UserFactory::REGISTRATION_START)->exists())->toBeFalse()
        ->and(User::withTrashed()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(User::onlyTrashed()->where('email', 'removido@example.com')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'bloqueado@example.com')->value('locked_user'))->toBeTrue();
});

test('running the seeder twice does not duplicate the scenario accounts', function (): void {
    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class);

    expect(User::withTrashed()->where('email', 'test@example.com')->count())->toBe(1);
});

test('factory dates stay between the registration start and now', function (): void {
    $users = User::factory()->count(30)->trashed()->create();

    $users->each(function (User $user): void {
        expect($user->created_at->greaterThanOrEqualTo(UserFactory::REGISTRATION_START))->toBeTrue()
            ->and($user->created_at->lessThanOrEqualTo(now()))->toBeTrue()
            ->and($user->email_verified_at->greaterThanOrEqualTo($user->created_at))->toBeTrue()
            ->and($user->last_login_at->greaterThanOrEqualTo($user->created_at))->toBeTrue()
            ->and($user->deleted_at->greaterThanOrEqualTo($user->created_at))->toBeTrue();
    });
});

test('factory states produce the expected attributes', function (): void {
    $user = User::factory()
        ->withPhoto()
        ->withPasswordHistory(3)
        ->withIpv6Login()
        ->withCustomSettings()
        ->create();

    expect($user->photo)->toStartWith('avatars/')
        ->and($user->old_passwords)->toHaveCount(3)
        ->and(filter_var($user->last_login_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))->not->toBeFalse()
        ->and($user->fresh()->settings->theme)->not->toBeNull();

    expect(User::factory()->neverLoggedIn()->create()->last_login_at)->toBeNull()
        ->and(User::factory()->inactive()->create()->last_activity_at->lessThan(now()->subMonths(6)))->toBeTrue()
        ->and(User::factory()->recentlyActive()->create()->last_activity_at->greaterThan(now()->subMinutes(30)))->toBeTrue()
        ->and(User::factory()->withStalePassword()->create()->password_changed_at->lessThan(now()->subYear()))->toBeTrue()
        ->and(User::factory()->registeredRecently()->create()->created_at->greaterThan(now()->subDays(31)))->toBeTrue();
});

test('a pending otp from the factory can be verified', function (): void {
    $user = User::factory()->withPendingOtp()->create();
    $expired = User::factory()->withExpiredOtp()->create();
    $oneTimeCode = resolve(OneTimeCode::class);

    expect($oneTimeCode->verify($user, 'login', UserFactory::DEFAULT_OTP_CODE))->toBeTrue()
        ->and($oneTimeCode->verify($expired, 'login', UserFactory::DEFAULT_OTP_CODE))->toBeFalse();
});

test('soft deleted users cannot sign in', function (): void {
    config(['dashboard.otp.enabled' => false]);
    $user = User::factory()->trashed()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

test('deleting a user keeps the record and its settings and locks the account', function (): void {
    $user = User::factory()->create(['remember_token' => 'token']);

    $user->delete();

    $deleted = User::withTrashed()->find($user->id);

    expect(User::query()->find($user->id))->toBeNull()
        ->and($deleted->trashed())->toBeTrue()
        ->and($deleted->locked_user)->toBeTrue()
        ->and($deleted->remember_token)->toBeNull()
        ->and(UserSetting::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

test('every soft deleted user is locked', function (): void {
    $this->seed(UserSeeder::class);

    User::factory()->count(5)->trashed()->create();

    expect(User::onlyTrashed()->where('locked_user', false)->exists())->toBeFalse();
});

test('not every user changed the password, confirmed the email or has a remember token', function (): void {
    User::factory()->count(60)->create();
    User::factory()->count(5)->unverified()->create();

    expect(User::query()->whereNull('password_changed_at')->exists())->toBeTrue()
        ->and(User::query()->whereNotNull('password_changed_at')->exists())->toBeTrue()
        ->and(User::query()->whereNull('remember_token')->exists())->toBeTrue()
        ->and(User::query()->whereNotNull('remember_token')->exists())->toBeTrue()
        ->and(User::query()->whereNull('email_verified_at')->whereNotNull('last_login_at')->exists())->toBeFalse();
});

test('the administrative user is the first user and can sign in', function (): void {
    config(['dashboard.otp.enabled' => false]);

    $this->seed(UserSeeder::class);

    $admin = User::query()->orderBy('id')->first();

    expect($admin->email)->toBe(UserSeeder::ADMIN_EMAIL)
        ->and($admin->name)->toBe(UserSeeder::ADMIN_NAME)
        ->and($admin->locked_user)->toBeFalse()
        ->and($admin->hasVerifiedEmail())->toBeTrue();

    Livewire::test('pages::auth.login')
        ->set('email', UserSeeder::ADMIN_EMAIL)
        ->set('password', 'Pa$$w0rd!@123@!')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));
});
