<?php

declare(strict_types=1);

namespace App\Enums;

use DomainException;

enum TicketStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';
    case Serving = 'serving';
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';

    /**
     * Get the statuses that the current status is allowed to transition to.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Waiting => [
                self::Called,
                self::Cancelled,
            ],
            self::Called => [
                self::Serving,
                self::Skipped,
                self::Waiting,
                self::Cancelled,
            ],
            self::Serving => [
                self::Completed,
                self::Cancelled,
            ],
            self::Skipped => [
                self::Called,
                self::Waiting,
                self::Cancelled,
            ],
            self::Completed, self::Cancelled => [],
        };
    }

    /**
     * Determine whether transitioning to the given status is permitted.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * Assert that transitioning to the given status is permitted.
     *
     * @throws DomainException
     */
    public function ensureCanTransitionTo(self $next): void
    {
        if (! $this->canTransitionTo($next)) {
            throw new DomainException(
                sprintf('Cannot transition ticket status from [%s] to [%s].', $this->value, $next->value)
            );
        }
    }

    /**
     * Determine whether a ticket in this status can be recalled to a counter.
     */
    public function canBeRecalled(): bool
    {
        return match ($this) {
            self::Called, self::Skipped => true,
            self::Waiting, self::Serving, self::Completed, self::Cancelled => false,
        };
    }

    /**
     * Assert that a ticket in this status can be recalled to a counter.
     *
     * @throws DomainException
     */
    public function ensureCanBeRecalled(): void
    {
        if (! $this->canBeRecalled()) {
            throw new DomainException(
                sprintf('Cannot recall a ticket whose current status is [%s].', $this->value)
            );
        }
    }

    /**
     * Determine whether this status is a final (terminal) state.
     */
    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * Determine whether the ticket is currently active in the live queue flow.
     */
    public function isActive(): bool
    {
        return match ($this) {
            self::Waiting, self::Called, self::Serving => true,
            self::Completed, self::Skipped, self::Cancelled => false,
        };
    }

    /**
     * Get the human-readable localized label for the status.
     */
    public function label(string $locale = 'ar'): string
    {
        if ($locale === 'en') {
            return match ($this) {
                self::Waiting => 'Waiting',
                self::Called => 'Called',
                self::Serving => 'Serving',
                self::Completed => 'Completed',
                self::Skipped => 'Skipped',
                self::Cancelled => 'Cancelled',
            };
        }

        return match ($this) {
            self::Waiting => 'قيد الانتظار',
            self::Called => 'تم الاستدعاء',
            self::Serving => 'قيد الخدمة',
            self::Completed => 'مكتملة',
            self::Skipped => 'تم التخطي',
            self::Cancelled => 'ملغاة',
        };
    }

    /**
     * Get the semantic UI color token for Dark Mode badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'amber',
            self::Called => 'sky',
            self::Serving => 'indigo',
            self::Completed => 'emerald',
            self::Skipped => 'orange',
            self::Cancelled => 'rose',
        };
    }
}
