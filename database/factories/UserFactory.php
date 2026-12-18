<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserSetting;
use App\Support\OneTimeCode;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public const string REGISTRATION_START = '2020-01-01 00:00:00';

    public const string DEFAULT_OTP_CODE = '123456';

    protected static ?string $password;

    /**
     * @var list<string>|null
     */
    protected static ?array $passwordHistory = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName().' '.fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'created_at' => fn (): CarbonInterface => self::dateBetween(self::REGISTRATION_START),
            'email_verified_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at'], self::endOfDay($attributes['created_at'])),
            'photo' => null,
            'password' => static::$password ??= Hash::make('password'),
            'password_changed_at' => fn (array $attributes): ?CarbonInterface => fake()->boolean(40) ? self::dateBetween($attributes['created_at']) : null,
            'force_password_change' => false,
            'old_passwords' => null,
            'two_factor_enabled' => false,
            'otp_code' => null,
            'otp_created_at' => null,
            'otp_attempts' => 0,
            'locked_user' => false,
            'last_login_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at']),
            'last_login_ip' => fn (): string => fake()->ipv4(),
            'last_activity_at' => fn (array $attributes): ?CarbonInterface => $attributes['last_login_at'] === null ? null : self::dateBetween($attributes['last_login_at']),
            'remember_token' => fn (): ?string => fake()->boolean(30) ? Str::random(60) : null,
            'updated_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at']),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->settings()->firstOrCreate();
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
            'last_login_at' => null,
            'last_login_ip' => null,
            'last_activity_at' => null,
            'remember_token' => null,
        ]);
    }

    public function locked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'locked_user' => true,
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes): array => [
            'force_password_change' => true,
        ]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'two_factor_enabled' => true,
        ]);
    }

    public function withPhoto(): static
    {
        return $this->state(fn (array $attributes): array => [
            'photo' => 'avatars/'.Str::lower((string) Str::ulid()).'.jpg',
        ]);
    }

    public function withPasswordHistory(int $count = User::PASSWORD_HISTORY_LIMIT): static
    {
        return $this->state(fn (array $attributes): array => [
            'old_passwords' => array_slice(self::passwordHistory(), 0, min($count, User::PASSWORD_HISTORY_LIMIT)),
            'password_changed_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at']),
        ]);
    }

    public function withStalePassword(): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_at' => self::dateBetween(self::REGISTRATION_START, now()->subYears(2)),
            'password_changed_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at'], now()->subYear()),
        ]);
    }

    public function withPendingOtp(string $code = self::DEFAULT_OTP_CODE, int $attempts = 0): static
    {
        return $this->afterCreating(function (User $user) use ($code, $attempts): void {
            $user->forceFill([
                'otp_code' => resolve(OneTimeCode::class)->hash($user, 'login', $code),
                'otp_created_at' => now(),
                'otp_attempts' => $attempts,
            ])->saveQuietly();
        });
    }

    public function withExpiredOtp(string $code = self::DEFAULT_OTP_CODE): static
    {
        return $this->afterCreating(function (User $user) use ($code): void {
            $user->forceFill([
                'otp_code' => resolve(OneTimeCode::class)->hash($user, 'login', $code),
                'otp_created_at' => now()->subDay(),
                'otp_attempts' => 0,
            ])->saveQuietly();
        });
    }

    public function neverLoggedIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_login_at' => null,
            'last_login_ip' => null,
            'last_activity_at' => null,
        ]);
    }

    public function withIpv6Login(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_login_ip' => fake()->ipv6(),
        ]);
    }

    public function recentlyActive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_login_at' => fn (array $attributes): CarbonInterface => self::dateBetween(Date::parse($attributes['created_at'])->max(now()->subHours(8))),
            'last_activity_at' => fn (array $attributes): CarbonInterface => self::dateBetween(Date::parse($attributes['last_login_at'])->max(now()->subMinutes(29))),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_at' => self::dateBetween(self::REGISTRATION_START, now()->subYear()),
            'last_login_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['created_at'], now()->subMonths(6)),
            'last_activity_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['last_login_at'], now()->subMonths(6)),
            'updated_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['last_activity_at'], now()->subMonths(6)),
        ]);
    }

    public function registeredBetween(DateTimeInterface|string $start, DateTimeInterface|string $end = 'now'): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_at' => self::dateBetween($start, $end),
        ]);
    }

    public function registeredRecently(): static
    {
        return $this->registeredBetween(now()->subDays(30));
    }

    public function trashed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'deleted_at' => fn (array $attributes): CarbonInterface => self::dateBetween($attributes['updated_at']),
            'locked_user' => true,
            'remember_token' => null,
        ]);
    }

    public function withCustomSettings(): static
    {
        return $this->afterCreating(function (User $user): void {
            $this->applySettings($user, UserSetting::factory()->customized()->for($user)->make()->only(array_keys(UserSetting::SYSTEM_DEFAULTS)));
        });
    }

    public function withPartialSettings(): static
    {
        return $this->afterCreating(function (User $user): void {
            $this->applySettings($user, UserSetting::factory()->partiallyCustomized()->for($user)->make()->only(array_keys(UserSetting::SYSTEM_DEFAULTS)));
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function withSettings(array $attributes): static
    {
        return $this->afterCreating(function (User $user) use ($attributes): void {
            $this->applySettings($user, $attributes);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applySettings(User $user, array $attributes): void
    {
        $user->settings()->updateOrCreate([], array_intersect_key($attributes, UserSetting::SYSTEM_DEFAULTS));
        $user->unsetRelation('settings');
    }

    private static function dateBetween(DateTimeInterface|string $start, DateTimeInterface|string $end = 'now'): CarbonInterface
    {
        $start = Date::parse($start);
        $end = Date::parse($end);

        return Date::instance(fake()->dateTimeBetween($start, $end->greaterThan($start) ? $end : $start));
    }

    private static function endOfDay(DateTimeInterface|string $date): CarbonInterface
    {
        return Date::parse($date)->addDay()->min(now());
    }

    /**
     * @return list<string>
     */
    private static function passwordHistory(): array
    {
        return static::$passwordHistory ??= array_map(
            fn (int $index): string => Hash::make('old-password-'.$index),
            range(1, User::PASSWORD_HISTORY_LIMIT),
        );
    }
}
