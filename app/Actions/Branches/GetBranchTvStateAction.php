<?php

declare(strict_types=1);

namespace App\Actions\Branches;

use App\DTOs\Branches\BranchTvStateData;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Ticket;

class GetBranchTvStateAction
{
    /**
     * Build the live TV state snapshot containing the latest called ticket and last 4 previously called tickets.
     */
    public function handle(Branch $branch): BranchTvStateData
    {
        $currentTicket = Ticket::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->whereIn('status', [TicketStatus::Called, TicketStatus::Serving])
            ->whereNotNull('called_at')
            ->with([
                'service' => static fn ($query) => $query->withoutGlobalScopes(),
                'counter' => static fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderByDesc('called_at')
            ->orderByDesc('id')
            ->first();

        $recentTickets = Ticket::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->whereNotNull('called_at')
            ->when(
                $currentTicket !== null,
                static fn ($query) => $query->whereKeyNot($currentTicket->id),
            )
            ->with([
                'service' => static fn ($query) => $query->withoutGlobalScopes(),
                'counter' => static fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderByDesc('called_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $waitingCount = Ticket::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->where('status', TicketStatus::Waiting)
            ->count();

        return new BranchTvStateData(
            branch: $branch,
            currentTicket: $currentTicket,
            recentTickets: $recentTickets,
            waitingCount: $waitingCount,
        );
    }
}
