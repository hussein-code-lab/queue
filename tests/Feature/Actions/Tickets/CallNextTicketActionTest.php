<?php

declare(strict_types=1);

use App\Actions\Tickets\CallNextTicketAction;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;

use function Pest\Laravel\freezeTime;
use function Pest\Laravel\travelBack;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

afterEach(function (): void {
    travelBack();
});

it('completes the current active ticket on the counter and calls the oldest waiting ticket in the branch', function (): void {
    freezeTime();

    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();

    $service = Service::factory()->for($branch)->create(['prefix_code' => 'A']);
    $otherService = Service::factory()->for($otherBranch)->create(['prefix_code' => 'B']);

    $counter = Counter::factory()->for($branch)->create();

    $currentServingTicket = Ticket::factory()
        ->for($branch)
        ->for($service)
        ->serving($counter)
        ->create(['created_at' => now()->subMinutes(15)]);

    $counter->update(['current_ticket_id' => $currentServingTicket->id]);

    Ticket::factory()->for($otherBranch)->for($otherService)->create([
        'ticket_number' => 'B-001',
        'created_at' => now()->subMinutes(20),
    ]);

    $oldestWaiting = Ticket::factory()->for($branch)->for($service)->create([
        'ticket_number' => 'A-002',
        'created_at' => now()->subMinutes(10),
    ]);

    $newerWaiting = Ticket::factory()->for($branch)->for($service)->create([
        'ticket_number' => 'A-003',
        'created_at' => now()->subMinutes(5),
    ]);

    $calledTicket = (new CallNextTicketAction)->handle($counter);

    expect($calledTicket)->not->toBeNull();
    expect($calledTicket->is($oldestWaiting))->toBeTrue();
    expect($calledTicket->status)->toBe(TicketStatus::Called);
    expect($calledTicket->counter_id)->toBe($counter->id);
    expect($calledTicket->called_at?->toIso8601String())->toBe(now()->toIso8601String());

    $currentServingTicket->refresh();
    expect($currentServingTicket->status)->toBe(TicketStatus::Completed);
    expect($currentServingTicket->completed_at?->toIso8601String())->toBe(now()->toIso8601String());

    expect($counter->fresh()->current_ticket_id)->toBe($oldestWaiting->id);
    expect($newerWaiting->fresh()->status)->toBe(TicketStatus::Waiting);
});

it('completes a called current ticket and clears counter current_ticket_id when queue is empty', function (): void {
    freezeTime();

    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();

    $currentCalledTicket = Ticket::factory()
        ->for($branch)
        ->for($service)
        ->called($counter)
        ->create();

    $counter->update(['current_ticket_id' => $currentCalledTicket->id]);

    $result = (new CallNextTicketAction)->handle($counter);

    expect($result)->toBeNull();

    $currentCalledTicket->refresh();
    expect($currentCalledTicket->status)->toBe(TicketStatus::Completed);
    expect($currentCalledTicket->serving_at)->not->toBeNull();
    expect($currentCalledTicket->completed_at?->toIso8601String())->toBe(now()->toIso8601String());

    expect($counter->fresh()->current_ticket_id)->toBeNull();
});

it('rejects calling next ticket from an inactive counter', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $inactiveCounter = Counter::factory()->for($branch)->inactive()->create();
    $waitingTicket = Ticket::factory()->for($branch)->for($service)->create();

    expect(static fn () => (new CallNextTicketAction)->handle($inactiveCounter))
        ->toThrow(DomainException::class, 'Cannot call next ticket from an inactive counter.');

    expect($waitingTicket->fresh()->status)->toBe(TicketStatus::Waiting);
});
