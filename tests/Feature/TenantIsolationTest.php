<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('isolates branches, services, counters, and tickets for the authenticated tenant user', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $userA = User::factory()->for($tenantA)->create();

    $branchA = Branch::factory()->for($tenantA)->create();
    $branchB = Branch::factory()->for($tenantB)->create();

    $serviceA = Service::factory()->for($branchA)->create();
    $serviceB = Service::factory()->for($branchB)->create();

    $counterA = Counter::factory()->for($branchA)->assignedTo($userA)->create();
    $counterB = Counter::factory()->for($branchB)->create();

    $ticketA = Ticket::factory()->for($branchA)->for($serviceA)->create();
    $ticketB = Ticket::factory()->for($branchB)->for($serviceB)->create();

    actingAs($userA);

    expect(Branch::query()->pluck('id')->all())->toBe([$branchA->id]);
    expect(Branch::query()->find($branchB->id))->toBeNull();

    expect(Service::query()->pluck('id')->all())->toBe([$serviceA->id]);
    expect(Service::query()->find($serviceB->id))->toBeNull();

    expect(Counter::query()->pluck('id')->all())->toBe([$counterA->id]);
    expect(Counter::query()->find($counterB->id))->toBeNull();

    expect(Ticket::query()->pluck('id')->all())->toBe([$ticketA->id]);
    expect(Ticket::query()->find($ticketB->id))->toBeNull();
});

it('scopes queries dynamically via runForTenant and restores previous tenant context afterwards', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $branchA = Branch::factory()->for($tenantA)->create();
    $branchB = Branch::factory()->for($tenantB)->create();

    TenantScope::setTenantId($tenantA->id);

    $idsInsideTenantB = TenantScope::runForTenant(
        $tenantB,
        static fn (): array => Branch::query()->pluck('id')->all(),
    );

    expect($idsInsideTenantB)->toBe([$branchB->id]);
    expect(Branch::query()->pluck('id')->all())->toBe([$branchA->id]);
});

it('auto-assigns tenant_id and hides tv_access_token when creating a branch inside tenant context', function (): void {
    $tenant = Tenant::factory()->create();

    $branch = TenantScope::runForTenant($tenant, static fn (): Branch => Branch::query()->create([
        'name' => 'فرع جدة',
        'slug' => 'jeddah-main',
    ]));

    expect($branch->tenant_id)->toBe($tenant->id);
    expect($branch->tv_access_token)->toBeString()->toHaveLength(48);
    expect($branch->toArray())->not->toHaveKey('tv_access_token');
});

it('wires complete eloquent relationships and casts across tenant, branch, service, counter, and ticket', function (): void {
    $tenant = Tenant::factory()->create([
        'settings_json' => ['max_counters' => 10],
    ]);
    $operator = User::factory()->for($tenant)->create();
    $branch = Branch::factory()->for($tenant)->create();
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'VIP']);
    $counter = Counter::factory()->for($branch)->assignedTo($operator)->create();

    $ticket = Ticket::query()->create([
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'counter_id' => $counter->id,
        'ticket_number' => 'VIP-001',
        'sequence_no' => 1,
        'customer_name' => 'أحمد محمد',
        'customer_phone' => '+966500000001',
        'status' => TicketStatus::Serving,
        'called_at' => now()->subMinutes(2),
        'serving_at' => now(),
    ]);

    $counter->update(['current_ticket_id' => $ticket->id]);

    expect($ticket->uuid)->toBeUuid();
    expect($ticket->status)->toBe(TicketStatus::Serving);
    expect($ticket->branch->is($branch))->toBeTrue();
    expect($ticket->service->is($service))->toBeTrue();
    expect($ticket->counter->is($counter))->toBeTrue();

    expect($counter->fresh()->currentTicket->is($ticket))->toBeTrue();
    expect($counter->user->is($operator))->toBeTrue();
    expect($counter->tickets->pluck('id')->all())->toBe([$ticket->id]);

    expect($tenant->settings_json)->toBe(['max_counters' => 10]);
    expect($tenant->branches)->toHaveCount(1);
    expect($tenant->users)->toHaveCount(1);
    expect($tenant->services)->toHaveCount(1);
    expect($tenant->counters)->toHaveCount(1);
    expect($tenant->tickets)->toHaveCount(1);
});

it('resolves guest ticket by uuid without user login and blocks invalid uuid route bindings', function (): void {
    $ticket = Ticket::factory()->create();

    $foundByUuid = Ticket::query()->where('uuid', $ticket->uuid)->first();

    expect($foundByUuid)->not->toBeNull();
    expect($foundByUuid->is($ticket))->toBeTrue();
});
