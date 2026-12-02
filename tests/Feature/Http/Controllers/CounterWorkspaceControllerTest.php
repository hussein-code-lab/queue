<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
use App\Events\TicketCalled;
use App\Events\TicketStatusUpdated;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('redirects unauthenticated browser requests to login and rejects unauthenticated json requests with 401', function (): void {
    $counter = Counter::factory()->create();

    get(route('counters.show', $counter))->assertRedirect(route('login'));
    postJson(route('counters.call_next', $counter))->assertUnauthorized();
});

it('prevents an operator of one tenant from viewing or controlling another tenant counter or ticket', function (): void {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $operatorA = User::factory()->for($tenantA)->create();

    $branchB = Branch::factory()->for($tenantB)->create();
    $serviceB = Service::factory()->for($branchB)->create();
    $counterB = Counter::factory()->for($branchB)->create();
    $waitingTicketB = Ticket::factory()->for($branchB)->for($serviceB)->create();
    $calledTicketB = Ticket::factory()->for($branchB)->for($serviceB)->called($counterB)->create();
    $counterB->update(['current_ticket_id' => $calledTicketB->id]);

    Event::fake([TicketCalled::class, TicketStatusUpdated::class]);

    actingAs($operatorA);

    get(route('counters.show', $counterB))->assertNotFound();
    postJson(route('counters.call_next', $counterB))->assertNotFound();
    patchJson(route('counters.tickets.update_status', [$counterB, $calledTicketB]), [
        'status' => 'serving',
    ])->assertNotFound();

    TenantScope::clearTenantId();

    expect(Ticket::withoutGlobalScopes()->find($waitingTicketB->id)?->status)->toBe(TicketStatus::Waiting);
    expect(Ticket::withoutGlobalScopes()->find($calledTicketB->id)?->status)->toBe(TicketStatus::Called);
    expect(Counter::withoutGlobalScopes()->find($counterB->id)?->current_ticket_id)->toBe($calledTicketB->id);

    Event::assertNotDispatched(TicketCalled::class);
    Event::assertNotDispatched(TicketStatusUpdated::class);
});

it('displays counter workspace and calls the next waiting ticket via callNext', function (): void {
    $tenant = Tenant::factory()->create();
    $operator = User::factory()->for($tenant)->create();
    $branch = Branch::factory()->for($tenant)->create();
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'A']);
    $counter = Counter::factory()->for($branch)->assignedTo($operator)->create(['name' => 'شباك ١']);

    $ticket = Ticket::factory()->for($branch)->for($service)->create([
        'ticket_number' => 'A-001',
    ]);

    actingAs($operator);

    get(route('counters.show', $counter))
        ->assertOk()
        ->assertViewIs('counter.workspace')
        ->assertSee('شباك ١')
        ->assertSee('استدعاء التالي')
        ->assertSee('إعادة النداء')
        ->assertSee('بدء الخدمة')
        ->assertSee('تأجيل')
        ->assertSee('إنهاء الخدمة')
        ->assertSee('data-service-timer', false);

    postJson(route('counters.call_next', $counter))
        ->assertOk()
        ->assertJsonPath('ticket.ticket_number', 'A-001')
        ->assertJsonPath('workspace.current_ticket.ticket_number', 'A-001')
        ->assertJsonCount(0, 'workspace.waiting_tickets');

    expect($ticket->fresh()->status)->toBe(TicketStatus::Called);
    expect($counter->fresh()->current_ticket_id)->toBe($ticket->id);
});

it('updates ticket status across serving, skipped, recall, and completed and validates input', function (): void {
    $tenant = Tenant::factory()->create();
    $operator = User::factory()->for($tenant)->create();
    $branch = Branch::factory()->for($tenant)->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->assignedTo($operator)->create();

    $ticket = Ticket::factory()->for($branch)->for($service)->called($counter)->create();
    $counter->update(['current_ticket_id' => $ticket->id]);

    actingAs($operator);

    patchJson(route('counters.tickets.update_status', [$counter, $ticket]), [
        'status' => 'invalid_state',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors([
            'status' => 'الحالة المحددة غير صالحة.',
        ]);

    patchJson(route('counters.tickets.update_status', [$counter, $ticket]), [
        'status' => 'skipped',
    ])->assertOk()
        ->assertJsonPath('ticket.status', TicketStatus::Skipped->value);

    patchJson(route('counters.tickets.update_status', [$counter, $ticket]), [
        'status' => 'recall',
    ])->assertOk()
        ->assertJsonPath('ticket.status', TicketStatus::Called->value);

    patchJson(route('counters.tickets.update_status', [$counter, $ticket]), [
        'status' => 'serving',
    ])->assertOk()
        ->assertJsonPath('ticket.status', TicketStatus::Serving->value);

    patchJson(route('counters.tickets.update_status', [$counter, $ticket]), [
        'status' => 'completed',
    ])->assertOk()
        ->assertJsonPath('ticket.status', TicketStatus::Completed->value);

    expect($counter->fresh()->current_ticket_id)->toBeNull();
});

it('returns 422 json when a forbidden state transition is requested on updateStatus', function (): void {
    $tenant = Tenant::factory()->create();
    $operator = User::factory()->for($tenant)->create();
    $branch = Branch::factory()->for($tenant)->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->assignedTo($operator)->create();

    $waitingTicket = Ticket::factory()->for($branch)->for($service)->create();

    actingAs($operator);

    patchJson(route('counters.tickets.update_status', [$counter, $waitingTicket]), [
        'status' => 'completed',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Cannot transition ticket status from [waiting] to [completed].');

    expect($waitingTicket->fresh()->status)->toBe(TicketStatus::Waiting);
});

it('allows a counter to recall a skipped ticket from another counter in the same branch while returning 404 for another branch', function (): void {
    $tenant = Tenant::factory()->create();
    $operator = User::factory()->for($tenant)->create();
    $branchA = Branch::factory()->for($tenant)->create();
    $branchB = Branch::factory()->for($tenant)->create();

    $serviceA = Service::factory()->for($branchA)->create();
    $serviceB = Service::factory()->for($branchB)->create();

    $counter1 = Counter::factory()->for($branchA)->create();
    $counter2 = Counter::factory()->for($branchA)->assignedTo($operator)->create();
    $ticketSkippedAtCounter1 = Ticket::factory()->for($branchA)->for($serviceA)->skipped($counter1)->create();

    $ticketInBranchB = Ticket::factory()->for($branchB)->for($serviceB)->create();

    actingAs($operator);

    patchJson(route('counters.tickets.update_status', [$counter2, $ticketSkippedAtCounter1]), [
        'status' => 'recall',
    ])->assertOk()
        ->assertJsonPath('ticket.status', TicketStatus::Called->value)
        ->assertJsonPath('ticket.counter_id', $counter2->id);

    patchJson(route('counters.tickets.update_status', [$counter2, $ticketInBranchB]), [
        'status' => 'cancelled',
    ])->assertNotFound();
});
