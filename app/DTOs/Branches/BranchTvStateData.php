<?php

declare(strict_types=1);

namespace App\DTOs\Branches;

use App\Models\Branch;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

readonly class BranchTvStateData
{
    /**
     * @param  Collection<int, Ticket>  $recentTickets
     */
    public function __construct(
        public Branch $branch,
        public ?Ticket $currentTicket,
        public Collection $recentTickets,
        public int $waitingCount,
    ) {}

    /**
     * Convert TV state data into a sanitized JSON-serializable array.
     *
     * @return array{
     *     branch: array{uuid: string, name: string, slug: string},
     *     current_ticket: array<string, mixed>|null,
     *     recent_tickets: list<array<string, mixed>>,
     *     waiting_count: int,
     *     synced_at: string
     * }
     */
    public function toArray(): array
    {
        return [
            'branch' => [
                'uuid' => $this->branch->uuid,
                'name' => $this->branch->name,
                'slug' => $this->branch->slug,
            ],
            'current_ticket' => $this->currentTicket !== null
                ? self::formatTicket($this->currentTicket)
                : null,
            'recent_tickets' => $this->recentTickets
                ->map(static fn (Ticket $ticket): array => self::formatTicket($ticket))
                ->values()
                ->all(),
            'waiting_count' => $this->waitingCount,
            'synced_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Format a ticket for public TV display without leaking customer PII.
     *
     * @return array{
     *     uuid: string,
     *     ticket_number: string,
     *     status: string,
     *     status_label: string,
     *     status_color: string,
     *     service_name: string|null,
     *     counter_name: string|null,
     *     called_at: string|null
     * }
     */
    private static function formatTicket(Ticket $ticket): array
    {
        return [
            'uuid' => $ticket->uuid,
            'ticket_number' => $ticket->ticket_number,
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'status_color' => $ticket->status->color(),
            'service_name' => $ticket->service?->name,
            'counter_name' => $ticket->counter?->name,
            'called_at' => $ticket->called_at?->toIso8601String(),
        ];
    }
}
