<?php

declare(strict_types=1);

namespace App\Actions\Counters;

use App\DTOs\Counters\CounterWorkspaceData;
use App\Enums\TicketStatus;
use App\Models\Counter;
use App\Models\Ticket;

class GetCounterWorkspaceDataAction
{
    /**
     * Gather the active ticket, FIFO waiting list, skipped tickets, and daily completion count for a counter.
     */
    public function handle(Counter $counter): CounterWorkspaceData
    {
        $counter->load(['branch', 'user', 'currentTicket.service']);

        $waitingTickets = Ticket::query()
            ->where('branch_id', $counter->branch_id)
            ->where('status', TicketStatus::Waiting)
            ->with('service')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $now = now();

        $skippedTickets = Ticket::query()
            ->where('branch_id', $counter->branch_id)
            ->where('status', TicketStatus::Skipped)
            ->whereBetween('created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->with('service')
            ->orderByDesc('called_at')
            ->orderByDesc('id')
            ->get();

        $completedTodayCount = Ticket::query()
            ->where('counter_id', $counter->id)
            ->where('status', TicketStatus::Completed)
            ->whereBetween('completed_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->count();

        return new CounterWorkspaceData(
            counter: $counter,
            waitingTickets: $waitingTickets,
            skippedTickets: $skippedTickets,
            completedTodayCount: $completedTodayCount,
        );
    }
}
