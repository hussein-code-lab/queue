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

class UpdateTicketStatusAction
{
    /**
     * Transition a ticket to a new lifecycle status (serving, completed, skipped, recall/called, waiting, or cancelled).
     *
     * @throws DomainException
     */
    public function handle(Ticket $ticket, TicketStatus $nextStatus, ?Counter $counter = null): Ticket
    {
        return $this->executeTransition($ticket, $nextStatus, $counter, isExplicitRecall: false);
    }

    /**
     * Re-announce or recall a called or skipped ticket back to a counter.
     *
     * @throws DomainException
     */
    public function recall(Ticket $ticket, ?Counter $counter = null): Ticket
    {
        return $this->executeTransition($ticket, TicketStatus::Called, $counter, isExplicitRecall: true);
    }

    /**
     * Execute the locked transactional state transition and synchronize counter assignment.
     *
     * @throws DomainException
     */
    private function executeTransition(
        Ticket $ticket,
        TicketStatus $nextStatus,
        ?Counter $counter,
        bool $isExplicitRecall,
    ): Ticket {
        return DB::transaction(static function () use ($ticket, $nextStatus, $counter, $isExplicitRecall): Ticket {
            $targetCounterId = $counter?->getKey() ?? $ticket->counter_id;

            $lockedCounter = $targetCounterId !== null
                ? Counter::query()->whereKey($targetCounterId)->lockForUpdate()->firstOrFail()
                : null;

            $lockedTicket = Ticket::query()
                ->whereKey($ticket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCounter === null && $lockedTicket->counter_id !== null) {
                $lockedCounter = Counter::query()
                    ->whereKey($lockedTicket->counter_id)
                    ->lockForUpdate()
                    ->first();
            }

            if ($lockedCounter !== null && $lockedCounter->branch_id !== $lockedTicket->branch_id) {
                throw new DomainException('Counter does not belong to the ticket branch.');
            }

            $isRecallOperation = $isExplicitRecall
                || ($nextStatus === TicketStatus::Called && $lockedTicket->status === TicketStatus::Called);

            if ($isRecallOperation) {
                $lockedTicket->status->ensureCanBeRecalled();
            } else {
                $lockedTicket->status->ensureCanTransitionTo($nextStatus);
            }

            $previousStatus = $lockedTicket->status;
            $now = now();

            if (in_array($nextStatus, [TicketStatus::Called, TicketStatus::Serving], true)) {
                if ($lockedCounter === null) {
                    throw new DomainException('A counter is required to call or serve a ticket.');
                }

                if (! $lockedCounter->is_active) {
                    throw new DomainException('Cannot assign a ticket to an inactive counter.');
                }

                if ($lockedCounter->current_ticket_id !== null && $lockedCounter->current_ticket_id !== $lockedTicket->id) {
                    $activeCounterTicket = Ticket::query()
                        ->whereKey($lockedCounter->current_ticket_id)
                        ->lockForUpdate()
                        ->first();

                    if ($activeCounterTicket !== null && $activeCounterTicket->status->isActive()) {
                        throw new DomainException('Counter is currently handling another active ticket.');
                    }
                }
            }

            match ($nextStatus) {
                TicketStatus::Called => $lockedTicket->update([
                    'counter_id' => $lockedCounter->id,
                    'status' => TicketStatus::Called,
                    'called_at' => $now,
                ]),
                TicketStatus::Serving => $lockedTicket->update([
                    'counter_id' => $lockedCounter->id,
                    'status' => TicketStatus::Serving,
                    'serving_at' => $now,
                ]),
                TicketStatus::Completed => $lockedTicket->update([
                    'status' => TicketStatus::Completed,
                    'completed_at' => $now,
                ]),
                TicketStatus::Skipped => $lockedTicket->update([
                    'status' => TicketStatus::Skipped,
                ]),
                TicketStatus::Waiting => $lockedTicket->update([
                    'counter_id' => null,
                    'status' => TicketStatus::Waiting,
                    'called_at' => null,
                    'serving_at' => null,
                ]),
                TicketStatus::Cancelled => $lockedTicket->update([
                    'status' => TicketStatus::Cancelled,
                ]),
            };

            if ($lockedCounter !== null) {
                if (in_array($nextStatus, [TicketStatus::Called, TicketStatus::Serving], true)) {
                    if ($lockedCounter->current_ticket_id !== $lockedTicket->id) {
                        $lockedCounter->update(['current_ticket_id' => $lockedTicket->id]);
                    }
                } elseif ($lockedCounter->current_ticket_id === $lockedTicket->id) {
                    $lockedCounter->update(['current_ticket_id' => null]);
                }
            }

            $lockedTicket->load(['branch', 'service', 'counter']);

            if ($nextStatus === TicketStatus::Called) {
                TicketCalled::dispatch($lockedTicket, isRecall: $isRecallOperation);
            } else {
                TicketStatusUpdated::dispatch($lockedTicket, $previousStatus);
            }

            return $lockedTicket;
        });
    }
}
