<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Counter;
use Illuminate\Database\Seeder;

class CounterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = Branch::withoutGlobalScopes()->first() ?? Branch::factory()->create();

        foreach (['شباك ١', 'شباك ٢', 'شباك ٣'] as $name) {
            Counter::withoutGlobalScopes()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'name' => $name,
                ],
                [
                    'is_active' => true,
                ],
            );
        }
    }
}
