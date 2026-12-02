<?php

declare(strict_types=1);

namespace App\DTOs\Tickets;

readonly class IssueTicketData
{
    public function __construct(
        public ?string $customerName = null,
        public ?string $customerPhone = null,
    ) {}

    /**
     * Create a new DTO instance from a validated input array.
     *
     * @param  array{customer_name?: string|null, customer_phone?: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        $name = isset($data['customer_name']) ? trim($data['customer_name']) : null;
        $phone = isset($data['customer_phone']) ? trim($data['customer_phone']) : null;

        return new self(
            customerName: $name !== '' ? $name : null,
            customerPhone: $phone !== '' ? $phone : null,
        );
    }
}
