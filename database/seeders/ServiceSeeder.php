<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = Branch::withoutGlobalScopes()->first() ?? Branch::factory()->create();

        $services = [
            ['prefix_code' => 'A', 'name' => 'خدمة العملاء', 'avg_service_minutes' => 10],
            ['prefix_code' => 'B', 'name' => 'العمليات المالية', 'avg_service_minutes' => 15],
            ['prefix_code' => 'V', 'name' => 'كبار العملاء VIP', 'avg_service_minutes' => 8],
        ];

        foreach ($services as $service) {
            Service::withoutGlobalScopes()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'prefix_code' => $service['prefix_code'],
                ],
                [
                    'name' => $service['name'],
                    'avg_service_minutes' => $service['avg_service_minutes'],
                    'is_active' => true,
                ],
            );
        }
    }
}
