<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            TenantSeeder::class,
            BranchSeeder::class,
            ServiceSeeder::class,
            CounterSeeder::class,
            TicketSeeder::class,
        ]);

        $tenant = Tenant::query()->first();

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'tenant_id' => $tenant?->id,
                'name' => 'مدير النظام',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ],
        );
    }
}
