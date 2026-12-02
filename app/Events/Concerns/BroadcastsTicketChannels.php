<?php

declare(strict_types=1);

namespace App\Events\Concerns;

use App\Models\Branch;
use App\Models\Ticket;
use Illuminate\Broadcasting\Channel;

trait BroadcastsTicketChannels
{
    /**
     * Put the queued broadcast job on the queue only after open DB transactions commit.
     */
    public bool $afterCommit = true;

    /**
     * Get the public channels the event should broadcast on.
     *
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        $ticket = $this->getTicket();

        $branchUuid = $ticket->relationLoaded('branch') && $ticket->branch !== null
            ? $ticket->branch->uuid
            : (string) Branch::withoutGlobalScopes()->whereKey($ticket->branch_id)->value('uuid');

        return [
            new Channel("branch.{$branchUuid}"),
            new Channel("ticket.{$ticket->uuid}"),
        ];
    }

    /**
     * Build a sanitized public payload for TV screens, counter dashboards, and mobile tickets.
     *
     * @return array{
     *     id: int,
     *     uuid: string,
     *     ticket_number: string,
     *     sequence_no: int,
     *     status: string,
     *     status_label: string,
     *     status_color: string,
     *     branch_uuid: string|null,
     *     service: array{id: int, name: string, prefix_code: string, avg_service_minutes: int}|null,
     *     counter: array{id: int, name: string}|null,
     *     called_at: string|null,
     *     serving_at: string|null,
     *     completed_at: string|null,
     *     created_at: string|null
     * }
     */
    protected function formatTicketPayload(): array
    {
        $ticket = $this->getTicket();
        $ticket->loadMissing(['branch', 'service', 'counter']);

        return [
            'id' => (int) $ticket->id,
            'uuid' => $ticket->uuid,
            'ticket_number' => $ticket->ticket_number,
            'sequence_no' => $ticket->sequence_no,
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'status_color' => $ticket->status->color(),
            'branch_uuid' => $ticket->branch?->uuid,
            'service' => $ticket->service !== null ? [
                'id' => (int) $ticket->service->id,
                'name' => $ticket->service->name,
                'prefix_code' => $ticket->service->prefix_code,
                'avg_service_minutes' => $ticket->service->avg_service_minutes,
            ] : null,
            'counter' => $ticket->counter !== null ? [
                'id' => (int) $ticket->counter->id,
                'name' => $ticket->counter->name,
            ] : null,
            'called_at' => $ticket->called_at?->toIso8601String(),
            'serving_at' => $ticket->serving_at?->toIso8601String(),
            'completed_at' => $ticket->completed_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
        ];
    }

    abstract protected function getTicket(): Ticket;
}
