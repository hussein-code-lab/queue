<?php

declare(strict_types=1);

namespace App\DTOs\Counters;

use App\Models\Counter;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

readonly class CounterWorkspaceData
{
    /**
     * @param  Collection<int, Ticket>  $waitingTickets
     * @param  Collection<int, Ticket>  $skippedTickets
     */
    public function __construct(
        public Counter $counter,
        public Collection $waitingTickets,
        public Collection $skippedTickets,
        public int $completedTodayCount,
    ) {}

    /**
     * Convert workspace state into a structured array for Alpine.js initialization and AJAX responses.
     *
     * @return array{
     *     current_ticket: array<string, mixed>|null,
     *     waiting_tickets: list<array<string, mixed>>,
     *     skipped_tickets: list<array<string, mixed>>,
     *     completed_today_count: int
     * }
     */
    public function toArray(): array
    {
        return [
            'current_ticket' => $this->counter->currentTicket !== null
                ? self::formatTicket($this->counter->currentTicket)
                : null,
            'waiting_tickets' => $this->waitingTickets
                ->map(static fn (Ticket $ticket): array => self::formatTicket($ticket))
                ->values()
                ->all(),
            'skipped_tickets' => $this->skippedTickets
                ->map(static fn (Ticket $ticket): array => self::formatTicket($ticket))
                ->values()
                ->all(),
            'completed_today_count' => $this->completedTodayCount,
        ];
    }

    /**
     * Format a ticket model for the authenticated operator counter workspace.
     *
     * @return array{
     *     id: int,
     *     uuid: string,
     *     ticket_number: string,
     *     sequence_no: int,
     *     status: string,
     *     status_label: string,
     *     status_color: string,
     *     customer_name: string|null,
     *     customer_phone: string|null,
     *     service_name: string|null,
     *     prefix_code: string|null,
     *     counter_id: int|null,
     *     called_at: string|null,
     *     serving_at: string|null,
     *     created_at: string|null
     * }
     */
    public static function formatTicket(Ticket $ticket): array
    {
        return [
            'id' => (int) $ticket->id,
            'uuid' => $ticket->uuid,
            'ticket_number' => $ticket->ticket_number,
            'sequence_no' => $ticket->sequence_no,
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'status_color' => $ticket->status->color(),
            'customer_name' => $ticket->customer_name,
            'customer_phone' => $ticket->customer_phone,
            'service_name' => $ticket->service?->name,
            'prefix_code' => $ticket->service?->prefix_code,
            'counter_id' => $ticket->counter_id !== null ? (int) $ticket->counter_id : null,
            'called_at' => $ticket->called_at?->toIso8601String(),
            'serving_at' => $ticket->serving_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
        ];
    }
}
