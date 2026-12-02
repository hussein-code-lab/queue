<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tickets\IssueTicketAction;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Models\Branch;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class KioskController extends Controller
{
    /**
     * Display the public ticket booking page for the given branch.
     */
    public function show(Branch $branch): View
    {
        abort_unless($branch->is_active, 404);

        $services = Service::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('kiosk.show', [
            'branch' => $branch,
            'services' => $services,
        ]);
    }

    /**
     * Issue a new queue ticket and redirect the customer to the live tracking page.
     */
    public function store(
        StoreTicketRequest $request,
        Branch $branch,
        IssueTicketAction $action,
    ): RedirectResponse {
        abort_unless($branch->is_active, 404);

        $service = Service::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->whereKey($request->integer('service_id'))
            ->firstOrFail();

        $ticket = $action->handle($branch, $service, $request->toDto());

        return to_route('tickets.track', $ticket);
    }
}
