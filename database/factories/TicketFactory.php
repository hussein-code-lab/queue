<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequenceNo = fake()->numberBetween(1, 500);

        return [
            'uuid' => (string) Str::uuid(),
            'service_id' => Service::factory(),
            'branch_id' => static fn (array $attributes): mixed => is_int($attributes['service_id'] ?? null)
                ? (Service::withoutGlobalScopes()->whereKey($attributes['service_id'])->value('branch_id') ?? Branch::factory())
                : Branch::factory(),
            'counter_id' => null,
            'ticket_number' => sprintf('A-%03d', $sequenceNo),
            'sequence_no' => $sequenceNo,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->e164PhoneNumber(),
            'status' => TicketStatus::Waiting,
            'called_at' => null,
            'serving_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that the ticket has been called to a counter.
     */
    public function called(?Counter $counter = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'counter_id' => $counter?->id ?? Counter::factory(),
            'status' => TicketStatus::Called,
            'called_at' => now(),
        ]);
    }

    /**
     * Indicate that the ticket is currently being served at a counter.
     */
    public function serving(?Counter $counter = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'counter_id' => $counter?->id ?? Counter::factory(),
            'status' => TicketStatus::Serving,
            'called_at' => now()->subMinutes(2),
            'serving_at' => now(),
        ]);
    }

    /**
     * Indicate that the ticket service has been completed.
     */
    public function completed(?Counter $counter = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'counter_id' => $counter?->id ?? Counter::factory(),
            'status' => TicketStatus::Completed,
            'called_at' => now()->subMinutes(10),
            'serving_at' => now()->subMinutes(8),
            'completed_at' => now(),
        ]);
    }

    /**
     * Indicate that the ticket was skipped after being called.
     */
    public function skipped(?Counter $counter = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'counter_id' => $counter?->id ?? Counter::factory(),
            'status' => TicketStatus::Skipped,
            'called_at' => now()->subMinutes(3),
        ]);
    }

    /**
     * Indicate that the ticket was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::Cancelled,
        ]);
    }
}
