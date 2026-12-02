<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Counters\GetCounterWorkspaceDataAction;
use App\Actions\Tickets\CallNextTicketAction;
use App\Actions\Tickets\UpdateTicketStatusAction;
use App\Http\Requests\Tickets\UpdateTicketStatusRequest;
use App\Models\Counter;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CounterWorkspaceController extends Controller
{
    /**
     * Display the authenticated operator's counter workspace.
     */
    public function show(Counter $counter, GetCounterWorkspaceDataAction $action): View
    {
        $workspace = $action->handle($counter);

        return view('counter.workspace', [
            'counter' => $workspace->counter,
            'workspace' => $workspace,
        ]);
    }

    /**
     * Finish the current active ticket (if any) and call the next waiting ticket in the branch.
     */
    public function callNext(
        Request $request,
        Counter $counter,
        CallNextTicketAction $action,
        GetCounterWorkspaceDataAction $workspaceAction,
    ): JsonResponse|RedirectResponse {
        $ticket = $action->handle($counter);

        if ($request->expectsJson()) {
            return response()->json([
                'ticket' => $ticket,
                'workspace' => $workspaceAction->handle($counter->fresh())->toArray(),
                'message' => $ticket !== null
                    ? "تم استدعاء التذكرة {$ticket->ticket_number}."
                    : 'لا توجد تذاكر قيد الانتظار حالياً.',
            ]);
        }

        return to_route('counters.show', $counter)->with(
            'status',
            $ticket !== null
                ? "تم استدعاء التذكرة {$ticket->ticket_number}."
                : 'لا توجد تذاكر قيد الانتظار حالياً.',
        );
    }

    /**
     * Update a ticket's lifecycle status (serving, completed, skipped, cancelled, or recall).
     */
    public function updateStatus(
        UpdateTicketStatusRequest $request,
        Counter $counter,
        Ticket $ticket,
        UpdateTicketStatusAction $action,
        GetCounterWorkspaceDataAction $workspaceAction,
    ): JsonResponse|RedirectResponse {
        abort_unless($ticket->branch_id === $counter->branch_id, 404);

        $updatedTicket = $request->isRecall()
            ? $action->recall($ticket, $counter)
            : $action->handle($ticket, $request->targetStatus(), $counter);

        if ($request->expectsJson()) {
            return response()->json([
                'ticket' => $updatedTicket,
                'workspace' => $workspaceAction->handle($counter->fresh())->toArray(),
                'message' => "تم تحديث حالة التذكرة {$updatedTicket->ticket_number}.",
            ]);
        }

        return to_route('counters.show', $counter)->with(
            'status',
            "تم تحديث حالة التذكرة {$updatedTicket->ticket_number}.",
        );
    }
}
