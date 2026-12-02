<?php

declare(strict_types=1);

namespace App\Actions\Tickets;

use App\DTOs\Tickets\IssueTicketData;
use App\Enums\TicketStatus;
use App\Events\TicketIssued;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueTicketAction
{
    /**
     * Issue a new sequential queue ticket for the given branch and service.
     *
     * @param  IssueTicketData|array{customer_name?: string|null, customer_phone?: string|null}  $customerData
     *
     * @throws DomainException
     */
    public function handle(
        Branch $branch,
        Service $service,
        IssueTicketData|array $customerData = new IssueTicketData,
    ): Ticket {
        $data = is_array($customerData)
            ? IssueTicketData::fromArray($customerData)
            : $customerData;

        return DB::transaction(static function () use ($branch, $service, $data): Ticket {
            $lockedBranch = Branch::withoutGlobalScopes()
                ->whereKey($branch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedService = Service::withoutGlobalScopes()
                ->whereKey($service->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedService->branch_id !== $lockedBranch->id) {
                throw new DomainException('The selected service does not belong to the specified branch.');
            }

            if (! $lockedBranch->is_active) {
                throw new DomainException('Cannot issue tickets for an inactive branch.');
            }

            if (! $lockedService->is_active) {
                throw new DomainException('Cannot issue tickets for an inactive service.');
            }

            $now = now();

            $lastSequence = Ticket::withoutGlobalScopes()
                ->where('branch_id', $lockedBranch->id)
                ->where('service_id', $lockedService->id)
                ->whereBetween('created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
                ->orderByDesc('sequence_no')
                ->lockForUpdate()
                ->value('sequence_no');

            $nextSequence = ((int) ($lastSequence ?? 0)) + 1;
            $ticketNumber = sprintf('%s-%03d', $lockedService->prefix_code, $nextSequence);

            $ticket = Ticket::withoutGlobalScopes()->create([
                'uuid' => (string) Str::uuid(),
                'branch_id' => $lockedBranch->id,
                'service_id' => $lockedService->id,
                'ticket_number' => $ticketNumber,
                'sequence_no' => $nextSequence,
                'customer_name' => $data->customerName,
                'customer_phone' => $data->customerPhone,
                'status' => TicketStatus::Waiting,
            ]);

            $ticket->setRelation('branch', $lockedBranch)
                ->setRelation('service', $lockedService);

            TicketIssued::dispatch($ticket);

            return $ticket;
        });
    }
}
