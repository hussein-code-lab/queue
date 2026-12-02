<?php

declare(strict_types=1);

use App\Actions\Tickets\IssueTicketAction;
use App\DTOs\Tickets\IssueTicketData;
use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Scopes\TenantScope;
use App\Models\Service;

use function Pest\Laravel\travelBack;
use function Pest\Laravel\travelTo;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

afterEach(function (): void {
    travelBack();
});

it('issues sequential ticket numbers per service within the same day and generates unique uuids', function (): void {
    travelTo('2026-12-02 10:00:00');

    $branch = Branch::factory()->create();
    $serviceA = Service::factory()->for($branch)->create(['prefix_code' => 'A']);
    $serviceB = Service::factory()->for($branch)->create(['prefix_code' => 'VIP']);

    $action = new IssueTicketAction;

    $firstA = $action->handle(
        $branch,
        $serviceA,
        new IssueTicketData(customerName: 'سارة العتيبي', customerPhone: '+966501112233'),
    );
    $secondA = $action->handle($branch, $serviceA);
    $firstB = $action->handle($branch, $serviceB, ['customer_name' => '  خالد  ', 'customer_phone' => '   ']);

    expect($firstA->sequence_no)->toBe(1);
    expect($firstA->ticket_number)->toBe('A-001');
    expect($firstA->uuid)->toBeUuid();
    expect($firstA->status)->toBe(TicketStatus::Waiting);
    expect($firstA->customer_name)->toBe('سارة العتيبي');
    expect($firstA->customer_phone)->toBe('+966501112233');

    expect($secondA->sequence_no)->toBe(2);
    expect($secondA->ticket_number)->toBe('A-002');
    expect($secondA->uuid)->toBeUuid()->not->toBe($firstA->uuid);

    expect($firstB->sequence_no)->toBe(1);
    expect($firstB->ticket_number)->toBe('VIP-001');
    expect($firstB->customer_name)->toBe('خالد');
    expect($firstB->customer_phone)->toBeNull();
});

it('resets sequence_no back to 1 on a new calendar day for the same service', function (): void {
    $branch = Branch::factory()->create();
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'A']);
    $action = new IssueTicketAction;

    travelTo('2026-12-02 23:55:00');
    $dayOneFirst = $action->handle($branch, $service);
    $dayOneSecond = $action->handle($branch, $service);

    travelTo('2026-12-03 08:05:00');
    $dayTwoFirst = $action->handle($branch, $service);

    expect($dayOneFirst->ticket_number)->toBe('A-001');
    expect($dayOneSecond->ticket_number)->toBe('A-002');
    expect($dayTwoFirst->sequence_no)->toBe(1);
    expect($dayTwoFirst->ticket_number)->toBe('A-001');
});

it('rejects issuing a ticket when service belongs to another branch', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $serviceOfBranchB = Service::factory()->for($branchB)->create();

    $action = new IssueTicketAction;

    expect(static fn () => $action->handle($branchA, $serviceOfBranchB))
        ->toThrow(DomainException::class, 'The selected service does not belong to the specified branch.');

    $this->assertDatabaseCount('tickets', 0);
});

it('rejects issuing a ticket when branch or service is inactive', function (): void {
    $inactiveBranch = Branch::factory()->inactive()->create();
    $activeServiceOnInactiveBranch = Service::factory()->for($inactiveBranch)->create();

    $activeBranch = Branch::factory()->create();
    $inactiveService = Service::factory()->for($activeBranch)->inactive()->create();

    $action = new IssueTicketAction;

    expect(static fn () => $action->handle($inactiveBranch, $activeServiceOnInactiveBranch))
        ->toThrow(DomainException::class, 'Cannot issue tickets for an inactive branch.');

    expect(static fn () => $action->handle($activeBranch, $inactiveService))
        ->toThrow(DomainException::class, 'Cannot issue tickets for an inactive service.');

    $this->assertDatabaseCount('tickets', 0);
});
