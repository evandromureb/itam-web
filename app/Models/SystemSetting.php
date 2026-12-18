<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SystemSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Throwable;

/**
 * @property list<int>|null $records_per_page_options
 */
#[Fillable([
    'app_name',
    'timezone',
    'locale',
    'date_format',
    'time_format',
    'currency',
    'logo_path',
    'logo_dark_path',
    'favicon_path',
    'default_theme',
    'layout_boxed',
    'content_centralizer',
    'pwa_mode',
    'sidebar_collapsed_default',
    'dashboard_refresh_seconds',
    'dashboard_default_period_days',
    'records_per_page',
    'records_per_page_options',
    'max_export_records',
    'audit_log_retention_days',
    'soft_delete_retention_days',
    'session_lifetime_minutes',
    'password_confirm_timeout_minutes',
    'idle_warning_seconds',
    'external_request_timeout_seconds',
    'allow_registration',
    'require_email_verification',
    'otp_enabled',
    'otp_length',
    'otp_expires_minutes',
    'otp_max_attempts',
    'auth_max_attempts',
    'auth_lockout_seconds',
    'auth_progressive_lockout',
    'password_min_length',
    'password_require_symbols',
    'password_check_uncompromised',
    'terms_of_use',
    'terms_of_use_updated_at',
    'privacy_policy',
    'privacy_policy_updated_at',
    'require_terms_acceptance',
    'maintenance_mode',
    'maintenance_message',
    'notifications_enabled',
    'updated_by',
])]
#[WithoutIncrementing]
class SystemSetting extends Model
{
    /** @use HasFactory<SystemSettingFactory> */
    use HasFactory;

    public const int SINGLETON_ID = 1;

    public const string CACHE_KEY = 'system_settings.attributes';

    protected $keyType = 'int';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'id' => self::SINGLETON_ID,
            'app_name' => (string) config('app.name', 'ITAM'),
            'timezone' => 'America/Sao_Paulo',
            'locale' => 'pt_BR',
            'date_format' => 'd/m/Y',
            'time_format' => 'H:i',
            'currency' => 'BRL',
            'logo_path' => null,
            'logo_dark_path' => null,
            'favicon_path' => null,
            'default_theme' => 'system',
            'layout_boxed' => (bool) config('dashboard.config.layout_boxed', false),
            'content_centralizer' => (bool) config('dashboard.config.content_centralizer', false),
            'pwa_mode' => (bool) config('dashboard.config.pwa_mode', true),
            'sidebar_collapsed_default' => false,
            'dashboard_refresh_seconds' => null,
            'dashboard_default_period_days' => 30,
            'records_per_page' => 15,
            'records_per_page_options' => [10, 15, 25, 50, 100],
            'max_export_records' => 10000,
            'audit_log_retention_days' => 365,
            'soft_delete_retention_days' => 90,
            'session_lifetime_minutes' => 120,
            'password_confirm_timeout_minutes' => 180,
            'idle_warning_seconds' => 60,
            'external_request_timeout_seconds' => 15,
            'allow_registration' => true,
            'require_email_verification' => true,
            'otp_enabled' => (bool) config('dashboard.otp.enabled', true),
            'otp_length' => (int) config('dashboard.otp.length', 6),
            'otp_expires_minutes' => (int) config('dashboard.otp.expires_in', 5),
            'otp_max_attempts' => (int) config('dashboard.otp.max_attempts', 5),
            'auth_max_attempts' => 5,
            'auth_lockout_seconds' => 60,
            'auth_progressive_lockout' => true,
            'password_min_length' => 10,
            'password_require_symbols' => true,
            'password_check_uncompromised' => true,
            'terms_of_use' => null,
            'terms_of_use_updated_at' => null,
            'privacy_policy' => null,
            'privacy_policy_updated_at' => null,
            'require_terms_acceptance' => false,
            'maintenance_mode' => false,
            'maintenance_message' => null,
            'notifications_enabled' => true,
        ];
    }

    public static function current(): self
    {
        /** @var array<string, mixed> $attributes */
        $attributes = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return self::query()->firstOrCreate(
                ['id' => self::SINGLETON_ID],
                self::defaults(),
            )->getAttributes();
        });

        return (new self)->newFromBuilder($attributes);
    }

    public static function currentOrNull(): ?self
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return null;
            }

            return self::current();
        } catch (Throwable) {
            return null;
        }
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function booted(): void
    {
        static::creating(function (self $setting): void {
            $setting->id = self::SINGLETON_ID;

            $setting->records_per_page_options ??= [10, 15, 25, 50, 100];
        });

        static::saved(function (): void {
            self::flushCache();
        });

        static::deleting(function (): never {
            throw new LogicException('System settings cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'layout_boxed' => 'boolean',
            'content_centralizer' => 'boolean',
            'pwa_mode' => 'boolean',
            'sidebar_collapsed_default' => 'boolean',
            'dashboard_refresh_seconds' => 'integer',
            'dashboard_default_period_days' => 'integer',
            'records_per_page' => 'integer',
            'records_per_page_options' => 'array',
            'max_export_records' => 'integer',
            'audit_log_retention_days' => 'integer',
            'soft_delete_retention_days' => 'integer',
            'session_lifetime_minutes' => 'integer',
            'password_confirm_timeout_minutes' => 'integer',
            'idle_warning_seconds' => 'integer',
            'external_request_timeout_seconds' => 'integer',
            'allow_registration' => 'boolean',
            'require_email_verification' => 'boolean',
            'otp_enabled' => 'boolean',
            'otp_length' => 'integer',
            'otp_expires_minutes' => 'integer',
            'otp_max_attempts' => 'integer',
            'auth_max_attempts' => 'integer',
            'auth_lockout_seconds' => 'integer',
            'auth_progressive_lockout' => 'boolean',
            'password_min_length' => 'integer',
            'password_require_symbols' => 'boolean',
            'password_check_uncompromised' => 'boolean',
            'terms_of_use_updated_at' => 'datetime',
            'privacy_policy_updated_at' => 'datetime',
            'require_terms_acceptance' => 'boolean',
            'maintenance_mode' => 'boolean',
            'notifications_enabled' => 'boolean',
        ];
    }
}
