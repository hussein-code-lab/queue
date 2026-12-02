<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = Branch::withoutGlobalScopes()->first() ?? Branch::factory()->create();
        $service = Service::withoutGlobalScopes()->where('branch_id', $branch->id)->first()
            ?? Service::factory()->for($branch)->create(['prefix_code' => 'A']);

        Ticket::factory()
            ->count(3)
            ->for($branch)
            ->for($service)
            ->sequence(
                ['sequence_no' => 1, 'ticket_number' => $service->prefix_code.'-001'],
                ['sequence_no' => 2, 'ticket_number' => $service->prefix_code.'-002'],
                ['sequence_no' => 3, 'ticket_number' => $service->prefix_code.'-003'],
            )
            ->create();
    }
}
