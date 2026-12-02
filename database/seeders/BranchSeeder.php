<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenant = Tenant::query()->first() ?? Tenant::factory()->create();

        Branch::withoutGlobalScopes()->firstOrCreate(
            ['slug' => 'riyadh-main'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'الفرع الرئيسي - الرياض',
                'is_active' => true,
            ],
        );
    }
}
