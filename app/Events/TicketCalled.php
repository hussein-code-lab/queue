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

class TicketCalled implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use BroadcastsTicketChannels, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public bool $isRecall = false,
    ) {}

    /**
     * Get the data to broadcast.
     *
     * @return array{ticket: array<string, mixed>, is_recall: bool}
     */
    public function broadcastWith(): array
    {
        return [
            'ticket' => $this->formatTicketPayload(),
            'is_recall' => $this->isRecall,
        ];
    }

    protected function getTicket(): Ticket
    {
        return $this->ticket;
    }
}
