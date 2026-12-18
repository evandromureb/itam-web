<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        SystemSetting::query()->firstOrCreate(
            ['id' => SystemSetting::SINGLETON_ID],
            SystemSetting::defaults(),
        );
    }
}
