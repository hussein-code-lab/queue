<?php

declare(strict_types=1);

namespace App\Events;

use App\Events\Concerns\BroadcastsTicketChannels;
use App\Models\Ticket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketIssued implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use BroadcastsTicketChannels, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ticket $ticket) {}

    /**
     * Get the data to broadcast.
     *
     * @return array{ticket: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        return [
            'ticket' => $this->formatTicketPayload(),
        ];
    }

    protected function getTicket(): Ticket
    {
        return $this->ticket;
    }
}
