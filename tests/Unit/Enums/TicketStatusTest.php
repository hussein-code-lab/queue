<?php

declare(strict_types=1);

use App\Enums\TicketStatus;

it('exposes the expected string backing values for all six queue states', function (): void {
    $values = array_map(
        static fn (TicketStatus $status): string => $status->value,
        TicketStatus::cases(),
    );

    expect($values)->toBe([
        'waiting',
        'called',
        'serving',
        'completed',
        'skipped',
        'cancelled',
    ]);
});

it('allows valid state transitions', function (TicketStatus $from, TicketStatus $to): void {
    $allowed = $from->canTransitionTo($to);

    expect($allowed)->toBeTrue();
})->with([
    'waiting to called' => [TicketStatus::Waiting, TicketStatus::Called],
    'waiting to cancelled' => [TicketStatus::Waiting, TicketStatus::Cancelled],
    'called to serving' => [TicketStatus::Called, TicketStatus::Serving],
    'called to skipped' => [TicketStatus::Called, TicketStatus::Skipped],
    'called back to waiting' => [TicketStatus::Called, TicketStatus::Waiting],
    'called to cancelled' => [TicketStatus::Called, TicketStatus::Cancelled],
    'serving to completed' => [TicketStatus::Serving, TicketStatus::Completed],
    'serving to cancelled' => [TicketStatus::Serving, TicketStatus::Cancelled],
    'skipped to called (recall)' => [TicketStatus::Skipped, TicketStatus::Called],
    'skipped to waiting (requeue)' => [TicketStatus::Skipped, TicketStatus::Waiting],
    'skipped to cancelled' => [TicketStatus::Skipped, TicketStatus::Cancelled],
]);

it('rejects invalid and self state transitions', function (TicketStatus $from, TicketStatus $to): void {
    $allowed = $from->canTransitionTo($to);

    expect($allowed)->toBeFalse();
})->with([
    'waiting to waiting' => [TicketStatus::Waiting, TicketStatus::Waiting],
    'waiting directly to serving' => [TicketStatus::Waiting, TicketStatus::Serving],
    'waiting directly to completed' => [TicketStatus::Waiting, TicketStatus::Completed],
    'waiting directly to skipped' => [TicketStatus::Waiting, TicketStatus::Skipped],
    'called to called' => [TicketStatus::Called, TicketStatus::Called],
    'called directly to completed' => [TicketStatus::Called, TicketStatus::Completed],
    'serving to waiting' => [TicketStatus::Serving, TicketStatus::Waiting],
    'serving to called' => [TicketStatus::Serving, TicketStatus::Called],
    'serving to serving' => [TicketStatus::Serving, TicketStatus::Serving],
    'serving to skipped' => [TicketStatus::Serving, TicketStatus::Skipped],
    'skipped directly to serving' => [TicketStatus::Skipped, TicketStatus::Serving],
    'skipped directly to completed' => [TicketStatus::Skipped, TicketStatus::Completed],
    'skipped to skipped' => [TicketStatus::Skipped, TicketStatus::Skipped],
    'completed to waiting' => [TicketStatus::Completed, TicketStatus::Waiting],
    'completed to called' => [TicketStatus::Completed, TicketStatus::Called],
    'completed to serving' => [TicketStatus::Completed, TicketStatus::Serving],
    'completed to skipped' => [TicketStatus::Completed, TicketStatus::Skipped],
    'completed to cancelled' => [TicketStatus::Completed, TicketStatus::Cancelled],
    'completed to completed' => [TicketStatus::Completed, TicketStatus::Completed],
    'cancelled to waiting' => [TicketStatus::Cancelled, TicketStatus::Waiting],
    'cancelled to called' => [TicketStatus::Cancelled, TicketStatus::Called],
    'cancelled to serving' => [TicketStatus::Cancelled, TicketStatus::Serving],
    'cancelled to completed' => [TicketStatus::Cancelled, TicketStatus::Completed],
    'cancelled to skipped' => [TicketStatus::Cancelled, TicketStatus::Skipped],
    'cancelled to cancelled' => [TicketStatus::Cancelled, TicketStatus::Cancelled],
]);

it('throws a domain exception when asserting a forbidden transition', function (): void {
    $status = TicketStatus::Completed;

    expect(static fn () => $status->ensureCanTransitionTo(TicketStatus::Serving))
        ->toThrow(DomainException::class, 'Cannot transition ticket status from [completed] to [serving].');
});

it('passes assertion without throwing when transition is permitted', function (): void {
    $status = TicketStatus::Waiting;

    expect(static fn () => $status->ensureCanTransitionTo(TicketStatus::Called))
        ->not->toThrow(DomainException::class);
});

it('identifies terminal statuses accurately', function (TicketStatus $status, bool $expected): void {
    $isTerminal = $status->isTerminal();

    expect($isTerminal)->toBe($expected);
})->with([
    'waiting is non-terminal' => [TicketStatus::Waiting, false],
    'called is non-terminal' => [TicketStatus::Called, false],
    'serving is non-terminal' => [TicketStatus::Serving, false],
    'skipped is non-terminal' => [TicketStatus::Skipped, false],
    'completed is terminal' => [TicketStatus::Completed, true],
    'cancelled is terminal' => [TicketStatus::Cancelled, true],
]);

it('identifies active live-queue statuses accurately', function (TicketStatus $status, bool $expected): void {
    $isActive = $status->isActive();

    expect($isActive)->toBe($expected);
})->with([
    'waiting is active' => [TicketStatus::Waiting, true],
    'called is active' => [TicketStatus::Called, true],
    'serving is active' => [TicketStatus::Serving, true],
    'completed is inactive' => [TicketStatus::Completed, false],
    'skipped is inactive' => [TicketStatus::Skipped, false],
    'cancelled is inactive' => [TicketStatus::Cancelled, false],
]);

it('allows recalling only called and skipped tickets', function (TicketStatus $status, bool $expected): void {
    expect($status->canBeRecalled())->toBe($expected);
})->with([
    'called can be recalled' => [TicketStatus::Called, true],
    'skipped can be recalled' => [TicketStatus::Skipped, true],
    'waiting cannot be recalled' => [TicketStatus::Waiting, false],
    'serving cannot be recalled' => [TicketStatus::Serving, false],
    'completed cannot be recalled' => [TicketStatus::Completed, false],
    'cancelled cannot be recalled' => [TicketStatus::Cancelled, false],
]);

it('throws a domain exception when asserting recall on a non-recallable status', function (): void {
    $status = TicketStatus::Waiting;

    expect(static fn () => $status->ensureCanBeRecalled())
        ->toThrow(DomainException::class, 'Cannot recall a ticket whose current status is [waiting].');
});

it('returns localized labels and dark-mode color tokens', function (TicketStatus $status, string $arabicLabel, string $englishLabel, string $color): void {
    expect($status->label())->toBe($arabicLabel);
    expect($status->label('en'))->toBe($englishLabel);
    expect($status->color())->toBe($color);
})->with([
    'waiting' => [TicketStatus::Waiting, 'قيد الانتظار', 'Waiting', 'amber'],
    'called' => [TicketStatus::Called, 'تم الاستدعاء', 'Called', 'sky'],
    'serving' => [TicketStatus::Serving, 'قيد الخدمة', 'Serving', 'indigo'],
    'completed' => [TicketStatus::Completed, 'مكتملة', 'Completed', 'emerald'],
    'skipped' => [TicketStatus::Skipped, 'تم التخطي', 'Skipped', 'orange'],
    'cancelled' => [TicketStatus::Cancelled, 'ملغاة', 'Cancelled', 'rose'],
]);
