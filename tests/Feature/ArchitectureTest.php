<?php

declare(strict_types=1);

use App\Events\TicketCalled;
use App\Events\TicketIssued;
use App\Events\TicketStatusUpdated;
use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;

arch('enums are string-backed and use strict types')
    ->expect('App\Enums')
    ->toBeStringBackedEnums()
    ->toUseStrictTypes();

arch('dtos are readonly classes and use strict types')
    ->expect('App\DTOs')
    ->toBeReadonly()
    ->toUseStrictTypes();

arch('models, scopes, events, actions, services, and http layer use strict types')
    ->expect(['App\Models', 'App\Events', 'App\Actions', 'App\Services', 'App\Http'])
    ->toUseStrictTypes();

arch('broadcast events implement ShouldBroadcast and ShouldDispatchAfterCommit')
    ->expect([
        TicketIssued::class,
        TicketCalled::class,
        TicketStatusUpdated::class,
    ])
    ->toImplement([ShouldBroadcast::class, ShouldDispatchAfterCommit::class]);

arch('tenant-owned models register TenantScope via ScopedBy attribute', function (): void {
    $tenantModels = [
        Branch::class,
        Service::class,
        Counter::class,
        Ticket::class,
    ];

    foreach ($tenantModels as $modelClass) {
        $reflection = new ReflectionClass($modelClass);
        $attributes = $reflection->getAttributes(ScopedBy::class);

        expect($attributes)->not->toBeEmpty();

        $scopes = (array) ($attributes[0]->getArguments()[0] ?? []);

        expect($scopes)->toContain(TenantScope::class);
    }
});

arch('application does not leave debugging calls')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();
