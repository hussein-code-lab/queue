<?php

declare(strict_types=1);

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Events\TicketCalled;
use App\Events\TicketStatusUpdated;
use App\Models\Counter;
use App\Models\Ticket;
use DomainException;
use Illuminate\Support\Facades\DB;

class CallNextTicketAction
{
    /**
     * Complete the counter's current active ticket (if any) and call the oldest waiting ticket in the branch.
     *
     * @throws DomainException
     */
    public function handle(Counter $counter): ?Ticket
    {
        return DB::transaction(static function () use ($counter): ?Ticket {
            $lockedCounter = Counter::query()
                ->whereKey($counter->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedCounter->is_active) {
                throw new DomainException('Cannot call next ticket from an inactive counter.');
            }

            $now = now();

            if ($lockedCounter->current_ticket_id !== null) {
                $currentTicket = Ticket::query()
                    ->whereKey($lockedCounter->current_ticket_id)
                    ->lockForUpdate()
                    ->first();

                if ($currentTicket !== null && ! $currentTicket->status->isTerminal()) {
                    $previousStatus = $currentTicket->status;

                    if ($currentTicket->status === TicketStatus::Called) {
                        $currentTicket->status->ensureCanTransitionTo(TicketStatus::Serving);
                        TicketStatus::Serving->ensureCanTransitionTo(TicketStatus::Completed);

                        $currentTicket->update([
                            'status' => TicketStatus::Completed,
                            'serving_at' => $currentTicket->serving_at ?? $now,
                            'completed_at' => $now,
                        ]);

                        $currentTicket->load(['branch', 'service', 'counter']);
                        TicketStatusUpdated::dispatch($currentTicket, $previousStatus);
                    } elseif ($currentTicket->status->canTransitionTo(TicketStatus::Completed)) {
                        $currentTicket->status->ensureCanTransitionTo(TicketStatus::Completed);

                        $currentTicket->update([
                            'status' => TicketStatus::Completed,
                            'completed_at' => $now,
                        ]);

                        $currentTicket->load(['branch', 'service', 'counter']);
                        TicketStatusUpdated::dispatch($currentTicket, $previousStatus);
                    }
                }
            }

            $nextTicket = Ticket::query()
                ->where('branch_id', $lockedCounter->branch_id)
                ->where('status', TicketStatus::Waiting)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($nextTicket === null) {
                if ($lockedCounter->current_ticket_id !== null) {
                    $lockedCounter->update(['current_ticket_id' => null]);
                }

                return null;
            }

            $nextTicket->status->ensureCanTransitionTo(TicketStatus::Called);

            $nextTicket->update([
                'counter_id' => $lockedCounter->id,
                'status' => TicketStatus::Called,
                'called_at' => $now,
            ]);

            $lockedCounter->update([
                'current_ticket_id' => $nextTicket->id,
            ]);

            $nextTicket->load(['branch', 'service', 'counter']);

            TicketCalled::dispatch($nextTicket);

            return $nextTicket;
        });
    }
}
