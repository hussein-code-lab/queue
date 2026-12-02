<?php

declare(strict_types=1);

use App\Actions\Tickets\UpdateTicketStatusAction;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;

use function Pest\Laravel\freezeTime;
use function Pest\Laravel\travel;
use function Pest\Laravel\travelBack;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

afterEach(function (): void {
    travelBack();
});

it('transitions a called ticket through serving to completed and frees the counter', function (): void {
    freezeTime();

    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();
    $ticket = Ticket::factory()->for($branch)->for($service)->called($counter)->create();
    $counter->update(['current_ticket_id' => $ticket->id]);

    $action = new UpdateTicketStatusAction;

    $servingTicket = $action->handle($ticket, TicketStatus::Serving, $counter);

    expect($servingTicket->status)->toBe(TicketStatus::Serving);
    expect($servingTicket->serving_at?->toIso8601String())->toBe(now()->toIso8601String());
    expect($counter->fresh()->current_ticket_id)->toBe($ticket->id);

    travel(5)->minutes();

    $completedTicket = $action->handle($servingTicket, TicketStatus::Completed, $counter);

    expect($completedTicket->status)->toBe(TicketStatus::Completed);
    expect($completedTicket->completed_at?->toIso8601String())->toBe(now()->toIso8601String());
    expect($counter->fresh()->current_ticket_id)->toBeNull();
});

it('skips a called ticket freeing the counter and allows recalling it later', function (): void {
    freezeTime();

    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();
    $ticket = Ticket::factory()->for($branch)->for($service)->called($counter)->create([
        'called_at' => now()->subMinutes(3),
    ]);
    $counter->update(['current_ticket_id' => $ticket->id]);

    $action = new UpdateTicketStatusAction;

    $skippedTicket = $action->handle($ticket, TicketStatus::Skipped, $counter);

    expect($skippedTicket->status)->toBe(TicketStatus::Skipped);
    expect($counter->fresh()->current_ticket_id)->toBeNull();

    travel(2)->minutes();

    $recalledTicket = $action->recall($skippedTicket, $counter);

    expect($recalledTicket->status)->toBe(TicketStatus::Called);
    expect($recalledTicket->counter_id)->toBe($counter->id);
    expect($recalledTicket->called_at?->toIso8601String())->toBe(now()->toIso8601String());
    expect($counter->fresh()->current_ticket_id)->toBe($ticket->id);
});

it('re-announces an already called ticket when recalled', function (): void {
    freezeTime();

    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();
    $originalCallTime = now()->subMinutes(1);
    $ticket = Ticket::factory()->for($branch)->for($service)->called($counter)->create([
        'called_at' => $originalCallTime,
    ]);
    $counter->update(['current_ticket_id' => $ticket->id]);

    $recalled = (new UpdateTicketStatusAction)->recall($ticket, $counter);

    expect($recalled->status)->toBe(TicketStatus::Called);
    expect($recalled->called_at?->gt($originalCallTime))->toBeTrue();
    expect($counter->fresh()->current_ticket_id)->toBe($ticket->id);
});

it('rejects invalid transitions and busy counter collisions without mutating state', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();

    $activeTicket = Ticket::factory()->for($branch)->for($service)->serving($counter)->create();
    $counter->update(['current_ticket_id' => $activeTicket->id]);

    $skippedTicket = Ticket::factory()->for($branch)->for($service)->skipped($counter)->create();
    $waitingTicket = Ticket::factory()->for($branch)->for($service)->create();

    $action = new UpdateTicketStatusAction;

    expect(static fn () => $action->handle($waitingTicket, TicketStatus::Completed))
        ->toThrow(DomainException::class, 'Cannot transition ticket status from [waiting] to [completed].');

    expect(static fn () => $action->recall($waitingTicket, $counter))
        ->toThrow(DomainException::class, 'Cannot recall a ticket whose current status is [waiting].');

    expect(static fn () => $action->recall($skippedTicket, $counter))
        ->toThrow(DomainException::class, 'Counter is currently handling another active ticket.');

    expect($waitingTicket->fresh()->status)->toBe(TicketStatus::Waiting);
    expect($skippedTicket->fresh()->status)->toBe(TicketStatus::Skipped);
    expect($counter->fresh()->current_ticket_id)->toBe($activeTicket->id);
});
