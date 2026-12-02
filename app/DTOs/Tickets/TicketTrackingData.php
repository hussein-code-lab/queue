<?php

declare(strict_types=1);

namespace App\DTOs\Tickets;

use App\Models\Ticket;

readonly class TicketTrackingData
{
    public function __construct(
        public Ticket $ticket,
        public int $peopleAhead,
        public int $estimatedWaitMinutes,
        public int $activeCountersCount,
    ) {}
}
