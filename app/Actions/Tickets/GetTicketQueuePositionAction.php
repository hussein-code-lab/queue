<?php

declare(strict_types=1);

namespace App\Actions\Tickets;

use App\DTOs\Tickets\TicketTrackingData;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

class GetTicketQueuePositionAction
{
    /**
     * Calculate the number of waiting customers ahead in the same branch and the estimated wait time.
     */
    public function handle(Ticket $ticket): TicketTrackingData
    {
        $branch = Branch::withoutGlobalScopes()->find($ticket->branch_id);
        $service = Service::withoutGlobalScopes()->find($ticket->service_id);
        $counter = $ticket->counter_id !== null
            ? Counter::withoutGlobalScopes()->find($ticket->counter_id)
            : null;

        $ticket->setRelation('branch', $branch)
            ->setRelation('service', $service)
            ->setRelation('counter', $counter);

        $activeCountersCount = Counter::withoutGlobalScopes()
            ->where('branch_id', $ticket->branch_id)
            ->where('is_active', true)
            ->count();

        if ($ticket->status !== TicketStatus::Waiting) {
            return new TicketTrackingData(
                ticket: $ticket,
                peopleAhead: 0,
                estimatedWaitMinutes: 0,
                activeCountersCount: $activeCountersCount,
            );
        }

        $peopleAhead = Ticket::withoutGlobalScopes()
            ->where('branch_id', $ticket->branch_id)
            ->where('status', TicketStatus::Waiting)
            ->where(static function (Builder $query) use ($ticket): void {
                $query->where('created_at', '<', $ticket->created_at)
                    ->orWhere(static function (Builder $tieBreaker) use ($ticket): void {
                        $tieBreaker->where('created_at', $ticket->created_at)
                            ->where('id', '<', $ticket->id);
                    });
            })
            ->count();

        $avgServiceMinutes = $service?->avg_service_minutes ?? 10;
        $divisor = max(1, $activeCountersCount);
        $estimatedWaitMinutes = (int) ceil(($peopleAhead * $avgServiceMinutes) / $divisor);

        return new TicketTrackingData(
            ticket: $ticket,
            peopleAhead: $peopleAhead,
            estimatedWaitMinutes: $estimatedWaitMinutes,
            activeCountersCount: $activeCountersCount,
        );
    }
}
