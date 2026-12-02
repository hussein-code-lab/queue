<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\TicketStatus;
use App\Events\Concerns\BroadcastsTicketChannels;
use App\Models\Ticket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketStatusUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use BroadcastsTicketChannels, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public ?TicketStatus $previousStatus = null,
    ) {}

    /**
     * Get the data to broadcast.
     *
     * @return array{ticket: array<string, mixed>, previous_status: string|null}
     */
    public function broadcastWith(): array
    {
        return [
            'ticket' => $this->formatTicketPayload(),
            'previous_status' => $this->previousStatus?->value,
        ];
    }

    protected function getTicket(): Ticket
    {
        return $this->ticket;
    }
}
