<?php

declare(strict_types=1);

use App\Actions\Tickets\CallNextTicketAction;
use App\Actions\Tickets\IssueTicketAction;
use App\Actions\Tickets\UpdateTicketStatusAction;
use App\DTOs\Tickets\IssueTicketData;
use App\Enums\TicketStatus;
use App\Events\TicketCalled;
use App\Events\TicketIssued;
use App\Events\TicketStatusUpdated;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('broadcasts TicketIssued on public branch and ticket uuid channels without exposing customer pii', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'A']);

    Event::fake([TicketIssued::class]);

    $ticket = (new IssueTicketAction)->handle(
        $branch,
        $service,
        new IssueTicketData(customerName: 'نورة القحطاني', customerPhone: '+966550001122'),
    );

    Event::assertDispatched(TicketIssued::class, function (TicketIssued $event) use ($branch, $ticket): bool {
        $channels = $event->broadcastOn();
        $channelNames = array_map(static fn (Channel $channel): string => $channel->name, $channels);
        $payload = $event->broadcastWith();

        expect($channels)->toHaveCount(2);
        expect($channels[0])->toBeInstanceOf(Channel::class)->not->toBeInstanceOf(PrivateChannel::class);
        expect($channels[1])->toBeInstanceOf(Channel::class)->not->toBeInstanceOf(PrivateChannel::class);
        expect($channelNames)->toBe([
            "branch.{$branch->uuid}",
            "ticket.{$ticket->uuid}",
        ]);
        expect($payload['ticket']['ticket_number'])->toBe('A-001');
        expect($payload['ticket']['status'])->toBe('waiting');
        expect($payload['ticket'])->not->toHaveKeys(['customer_phone', 'customer_name']);

        return true;
    });
});

it('broadcasts TicketStatusUpdated for finished ticket and TicketCalled for next ticket in CallNextTicketAction', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'A']);
    $counter = Counter::factory()->for($branch)->create(['name' => 'شباك ١']);

    $previousTicket = Ticket::factory()
        ->for($branch)
        ->for($service)
        ->serving($counter)
        ->create(['ticket_number' => 'A-001']);
    $counter->update(['current_ticket_id' => $previousTicket->id]);

    $waitingTicket = Ticket::factory()
        ->for($branch)
        ->for($service)
        ->create(['ticket_number' => 'A-002']);

    Event::fake([TicketStatusUpdated::class, TicketCalled::class]);

    $calledTicket = (new CallNextTicketAction)->handle($counter);

    expect($calledTicket?->is($waitingTicket))->toBeTrue();

    Event::assertDispatched(TicketStatusUpdated::class, function (TicketStatusUpdated $event) use ($branch, $previousTicket): bool {
        $channelNames = array_map(static fn (Channel $channel): string => $channel->name, $event->broadcastOn());
        $payload = $event->broadcastWith();

        return $channelNames === ["branch.{$branch->uuid}", "ticket.{$previousTicket->uuid}"]
            && $payload['ticket']['status'] === TicketStatus::Completed->value
            && $payload['previous_status'] === TicketStatus::Serving->value;
    });

    Event::assertDispatched(TicketCalled::class, function (TicketCalled $event) use ($branch, $waitingTicket): bool {
        $channelNames = array_map(static fn (Channel $channel): string => $channel->name, $event->broadcastOn());
        $payload = $event->broadcastWith();

        return $channelNames === ["branch.{$branch->uuid}", "ticket.{$waitingTicket->uuid}"]
            && $payload['ticket']['status'] === TicketStatus::Called->value
            && $payload['ticket']['counter']['name'] === 'شباك ١'
            && $payload['is_recall'] === false;
    });
});

it('broadcasts TicketStatusUpdated on status changes and TicketCalled with is_recall true on recall', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();
    $counter = Counter::factory()->for($branch)->create();
    $ticket = Ticket::factory()->for($branch)->for($service)->called($counter)->create();
    $counter->update(['current_ticket_id' => $ticket->id]);

    $action = new UpdateTicketStatusAction;

    Event::fake([TicketStatusUpdated::class, TicketCalled::class]);

    $action->recall($ticket, $counter);

    Event::assertDispatched(TicketCalled::class, static fn (TicketCalled $event): bool => $event->isRecall === true);

    $action->handle($ticket->fresh(), TicketStatus::Serving, $counter);

    Event::assertDispatched(TicketStatusUpdated::class, static function (TicketStatusUpdated $event): bool {
        $payload = $event->broadcastWith();

        return $payload['ticket']['status'] === TicketStatus::Serving->value
            && $payload['previous_status'] === TicketStatus::Called->value;
    });
});

it('discards broadcast events when an enclosing database transaction rolls back', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create();

    Event::fake([TicketIssued::class]);

    try {
        DB::transaction(function () use ($branch, $service): void {
            (new IssueTicketAction)->handle($branch, $service);

            throw new RuntimeException('Simulated failure before outer transaction commits.');
        });
    } catch (RuntimeException) {
        // Expected rollback path.
    }

    Event::assertNotDispatched(TicketIssued::class);
    $this->assertDatabaseCount('tickets', 0);
});
