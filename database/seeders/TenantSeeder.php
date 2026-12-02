<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tenant::query()->firstOrCreate(
            ['slug' => 'elite-smart-services'],
            [
                'name' => 'شركة النخبة للخدمات الذكية',
                'is_active' => true,
                'settings_json' => [
                    'default_locale' => 'ar',
                    'timezone' => 'Asia/Riyadh',
                    'notifications_enabled' => true,
                ],
            ],
        );
    }
}
