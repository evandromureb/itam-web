<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $theme
 * @property bool|null $sidebar_collapsed
 * @property bool|null $layout_boxed
 * @property bool|null $content_centralizer
 * @property string|null $timezone
 * @property string|null $locale
 * @property string|null $date_format
 * @property string|null $time_format
 * @property int|null $records_per_page
 * @property int|null $dashboard_refresh_seconds
 * @property int|null $dashboard_default_period_days
 * @property bool|null $notifications_enabled
 */
#[Fillable([
    'theme',
    'sidebar_collapsed',
    'layout_boxed',
    'content_centralizer',
    'timezone',
    'locale',
    'date_format',
    'time_format',
    'records_per_page',
    'dashboard_refresh_seconds',
    'dashboard_default_period_days',
    'notifications_enabled',
])]
class UserSetting extends Model
{
    /** @use HasFactory<UserSettingFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const array SYSTEM_DEFAULTS = [
        'theme' => 'default_theme',
        'sidebar_collapsed' => 'sidebar_collapsed_default',
        'layout_boxed' => 'layout_boxed',
        'content_centralizer' => 'content_centralizer',
        'timezone' => 'timezone',
        'locale' => 'locale',
        'date_format' => 'date_format',
        'time_format' => 'time_format',
        'records_per_page' => 'records_per_page',
        'dashboard_refresh_seconds' => 'dashboard_refresh_seconds',
        'dashboard_default_period_days' => 'dashboard_default_period_days',
        'notifications_enabled' => 'notifications_enabled',
    ];

    public function resolved(string $key): mixed
    {
        if (! array_key_exists($key, self::SYSTEM_DEFAULTS)) {
            throw new InvalidArgumentException("Unknown user setting [{$key}].");
        }

        return $this->{$key} ?? SystemSetting::currentOrNull()?->{self::SYSTEM_DEFAULTS[$key]};
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sidebar_collapsed' => 'boolean',
            'layout_boxed' => 'boolean',
            'content_centralizer' => 'boolean',
            'records_per_page' => 'integer',
            'dashboard_refresh_seconds' => 'integer',
            'dashboard_default_period_days' => 'integer',
            'notifications_enabled' => 'boolean',
        ];
    }
}
