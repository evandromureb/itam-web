<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserSetting>
 */
class UserSettingFactory extends Factory
{
    public const array THEMES = ['system', 'light', 'dark'];

    public const array LOCALES = ['pt_BR', 'en', 'es'];

    public const array TIMEZONES = ['America/Sao_Paulo', 'America/Manaus', 'America/Recife', 'America/New_York', 'Europe/Lisbon', 'UTC'];

    public const array DATE_FORMATS = ['d/m/Y', 'Y-m-d', 'm/d/Y', 'd.m.Y'];

    public const array TIME_FORMATS = ['H:i', 'H:i:s', 'h:i A'];

    public const array RECORDS_PER_PAGE = [10, 15, 25, 50, 100];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'theme' => null,
            'sidebar_collapsed' => null,
            'layout_boxed' => null,
            'content_centralizer' => null,
            'timezone' => null,
            'locale' => null,
            'date_format' => null,
            'time_format' => null,
            'records_per_page' => null,
            'dashboard_refresh_seconds' => null,
            'dashboard_default_period_days' => null,
            'notifications_enabled' => null,
        ];
    }

    public function customized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'theme' => fake()->randomElement(self::THEMES),
            'sidebar_collapsed' => fake()->boolean(),
            'layout_boxed' => fake()->boolean(30),
            'content_centralizer' => fake()->boolean(20),
            'timezone' => fake()->randomElement(self::TIMEZONES),
            'locale' => fake()->randomElement(self::LOCALES),
            'date_format' => fake()->randomElement(self::DATE_FORMATS),
            'time_format' => fake()->randomElement(self::TIME_FORMATS),
            'records_per_page' => fake()->randomElement(self::RECORDS_PER_PAGE),
            'dashboard_refresh_seconds' => fake()->optional(0.5)->numberBetween(10, 3600),
            'dashboard_default_period_days' => fake()->randomElement([7, 15, 30, 60, 90, 180, 365]),
            'notifications_enabled' => fake()->boolean(80),
        ]);
    }

    public function partiallyCustomized(): static
    {
        return $this->state(function (array $attributes): array {
            $customized = self::new()->customized()->raw(['user_id' => null]);
            $fields = fake()->randomElements(array_keys(UserSetting::SYSTEM_DEFAULTS), fake()->numberBetween(1, 5));

            return array_intersect_key($customized, array_flip($fields));
        });
    }
}
