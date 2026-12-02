<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Scopes\TenantScope;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
#[Fillable([
    'uuid',
    'branch_id',
    'service_id',
    'counter_id',
    'ticket_number',
    'sequence_no',
    'customer_name',
    'customer_phone',
    'status',
    'called_at',
    'serving_at',
    'completed_at',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasUuids;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TicketStatus::Waiting->value,
    ];

    /**
     * Get the columns that should receive a unique UUID identifier.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_no' => 'integer',
            'status' => TicketStatus::class,
            'called_at' => 'datetime',
            'serving_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Scope query to tickets waiting in the queue.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function waiting(Builder $query): Builder
    {
        return $query->where('status', TicketStatus::Waiting);
    }

    /**
     * Scope query to tickets currently active in the live queue flow.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function activeInQueue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            TicketStatus::Waiting,
            TicketStatus::Called,
            TicketStatus::Serving,
        ]);
    }

    /**
     * Get the branch where the ticket was issued.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the service requested by this ticket.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the counter handling or having handled this ticket.
     *
     * @return BelongsTo<Counter, $this>
     */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }
}
