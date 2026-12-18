<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string|null $ulid
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $photo
 * @property string $password
 * @property CarbonImmutable|null $password_changed_at
 * @property bool $force_password_change
 * @property list<string>|null $old_passwords
 * @property bool $two_factor_enabled
 * @property string|null $otp_code
 * @property CarbonImmutable|null $otp_created_at
 * @property int $otp_attempts
 * @property bool $locked_user
 * @property CarbonImmutable|null $last_login_at
 * @property string|null $last_login_ip
 * @property CarbonImmutable|null $last_activity_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read UserSetting $settings
 */
#[Fillable(['name', 'email', 'password', 'photo'])]
#[Hidden(['password', 'remember_token', 'old_passwords', 'otp_code', 'otp_created_at', 'otp_attempts'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable, SoftDeletes;

    public const int PASSWORD_HISTORY_LIMIT = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'force_password_change' => false,
        'two_factor_enabled' => false,
        'otp_attempts' => 0,
        'locked_user' => false,
    ];

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * @return HasOne<UserSetting, $this>
     */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class)->withDefault();
    }

    public function setting(string $key): mixed
    {
        return $this->settings->resolved($key);
    }

    public function isLocked(): bool
    {
        return $this->locked_user;
    }

    public function mustChangePassword(): bool
    {
        return $this->force_password_change;
    }

    public function hasUsedPassword(string $password): bool
    {
        foreach ([$this->getAuthPassword(), ...($this->old_passwords ?? [])] as $hash) {
            if (Hash::check($password, $hash)) {
                return true;
            }
        }

        return false;
    }

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            $user->settings()->firstOrCreate();
        });

        static::softDeleted(function (User $user): void {
            $user->forceFill([
                'locked_user' => true,
                'remember_token' => null,
            ])->saveQuietly();
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if ($user->isDirty('password')) {
                $previousHash = $user->getOriginal('password');

                $user->old_passwords = array_slice(
                    array_values(array_filter([$previousHash, ...($user->old_passwords ?? [])], is_string(...))),
                    0,
                    self::PASSWORD_HISTORY_LIMIT,
                );
                $user->password_changed_at = now();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'force_password_change' => 'boolean',
            'old_passwords' => 'array',
            'two_factor_enabled' => 'boolean',
            'otp_created_at' => 'datetime',
            'otp_attempts' => 'integer',
            'locked_user' => 'boolean',
            'last_login_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }
}
