<?php

declare(strict_types=1);

use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;

use function Pest\Laravel\get;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('calculates people ahead in the same branch and estimated wait minutes accurately', function (): void {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();

    $service = Service::factory()->for($branch)->create(['avg_service_minutes' => 10]);
    $otherService = Service::factory()->for($otherBranch)->create(['avg_service_minutes' => 15]);

    Counter::factory()->count(2)->for($branch)->create();
    Counter::factory()->for($branch)->inactive()->create();

    Ticket::factory()->for($otherBranch)->for($otherService)->create([
        'created_at' => now()->subMinutes(20),
    ]);

    Ticket::factory()->count(3)->for($branch)->for($service)->sequence(
        ['created_at' => now()->subMinutes(15)],
        ['created_at' => now()->subMinutes(12)],
        ['created_at' => now()->subMinutes(9)],
    )->create();

    $customerTicket = Ticket::factory()->for($branch)->for($service)->create([
        'ticket_number' => 'A-004',
        'created_at' => now()->subMinutes(5),
    ]);

    Ticket::factory()->for($branch)->for($service)->create([
        'created_at' => now()->subMinute(),
    ]);

    get(route('tickets.track', $customerTicket))
        ->assertOk()
        ->assertSee('A-004')
        ->assertViewHas('peopleAhead', 3)
        ->assertViewHas('estimatedWaitMinutes', 15);
});

it('returns zero people ahead and zero wait minutes when ticket is already called', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create(['avg_service_minutes' => 10]);
    $counter = Counter::factory()->for($branch)->create();

    Ticket::factory()->for($branch)->for($service)->create([
        'created_at' => now()->subMinutes(10),
    ]);

    $calledTicket = Ticket::factory()->for($branch)->for($service)->called($counter)->create([
        'created_at' => now()->subMinutes(2),
    ]);

    get(route('tickets.track', $calledTicket))
        ->assertOk()
        ->assertSee("window.Echo.channel('ticket.' + this.ticketUuid)", false)
        ->assertSee('navigator.vibrate([300, 100, 300])', false)
        ->assertSee('border-emerald-500', false)
        ->assertSee('حان دورك الآن! يرجى التوجه إلى الشباك')
        ->assertViewHas('peopleAhead', 0)
        ->assertViewHas('estimatedWaitMinutes', 0);
});

it('returns 404 when binding a malformed non-uuid ticket parameter', function (): void {
    get('/t/not-a-valid-uuid')->assertNotFound();
});
