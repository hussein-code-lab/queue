<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tickets\GetTicketQueuePositionAction;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;

class TicketTrackerController extends Controller
{
    /**
     * Display the live mobile queue tracking view for the given ticket.
     */
    public function show(Ticket $ticket, GetTicketQueuePositionAction $action): View
    {
        $tracking = $action->handle($ticket);

        return view('tickets.track', [
            'ticket' => $tracking->ticket,
            'peopleAhead' => $tracking->peopleAhead,
            'estimatedWaitMinutes' => $tracking->estimatedWaitMinutes,
            'tracking' => $tracking,
        ]);
    }
}
