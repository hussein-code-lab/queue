<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
use App\Events\TicketIssued;
use App\Models\Branch;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('displays active branch kiosk page with only active services of that branch', function (): void {
    $branch = Branch::factory()->create(['name' => 'فرع العليا', 'slug' => 'olaya-branch']);
    $otherBranch = Branch::factory()->create();

    Service::factory()->for($branch)->create(['name' => 'فتح حساب', 'prefix_code' => 'A']);
    Service::factory()->for($branch)->inactive()->create(['name' => 'خدمة متوقفة', 'prefix_code' => 'X']);
    Service::factory()->for($otherBranch)->create(['name' => 'خدمة فرع آخر', 'prefix_code' => 'B']);

    get(route('kiosk.show', $branch))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('family=Cairo', false)
        ->assertSee('bg-slate-950', false)
        ->assertSee('kioskBooking', false)
        ->assertSee('فرع العليا')
        ->assertSee('فتح حساب')
        ->assertDontSee('خدمة متوقفة')
        ->assertDontSee('خدمة فرع آخر');
});

it('returns 404 when visiting kiosk of an inactive branch', function (): void {
    $inactiveBranch = Branch::factory()->inactive()->create(['slug' => 'closed-branch']);

    get(route('kiosk.show', $inactiveBranch))->assertNotFound();
});

it('issues a ticket from kiosk, persists it in database, dispatches TicketIssued, and redirects to tickets.track', function (): void {
    $branch = Branch::factory()->create(['slug' => 'riyadh-kiosk']);
    $service = Service::factory()->for($branch)->create(['prefix_code' => 'VIP']);

    Event::fake([TicketIssued::class]);

    $response = post(route('kiosk.store', $branch), [
        'service_id' => $service->id,
        'customer_name' => '  فهد السبيعي  ',
        'customer_phone' => '+966 50 123-4567',
    ]);

    $ticket = Ticket::withoutGlobalScopes()->first();

    expect($ticket)->not->toBeNull();

    assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'ticket_number' => 'VIP-001',
        'sequence_no' => 1,
        'customer_name' => 'فهد السبيعي',
        'customer_phone' => '+966501234567',
        'status' => TicketStatus::Waiting->value,
    ]);

    Event::assertDispatched(
        TicketIssued::class,
        static fn (TicketIssued $event): bool => $event->ticket->is($ticket),
    );

    $response->assertRedirect(route('tickets.track', $ticket));
});

it('rejects inactive or cross-branch service_id in StoreTicketRequest', function (): void {
    $branch = Branch::factory()->create(['slug' => 'main-kiosk']);
    $otherBranch = Branch::factory()->create();

    $inactiveService = Service::factory()->for($branch)->inactive()->create();
    $foreignService = Service::factory()->for($otherBranch)->create();

    post(route('kiosk.store', $branch), [
        'service_id' => $inactiveService->id,
    ])->assertSessionHasErrors([
        'service_id' => 'الخدمة المختارة غير متاحة أو غير نشطة في هذا الفرع.',
    ]);

    post(route('kiosk.store', $branch), [
        'service_id' => $foreignService->id,
    ])->assertSessionHasErrors([
        'service_id' => 'الخدمة المختارة غير متاحة أو غير نشطة في هذا الفرع.',
    ]);

    $this->assertDatabaseCount('tickets', 0);
});

it('validates customer_name length and customer_phone format', function (): void {
    $branch = Branch::factory()->create(['slug' => 'val-kiosk']);
    $service = Service::factory()->for($branch)->create();

    post(route('kiosk.store', $branch), [
        'service_id' => $service->id,
        'customer_name' => str_repeat('أ', 101),
        'customer_phone' => 'invalid-phone',
    ])->assertSessionHasErrors([
        'customer_name' => 'يجب ألا يتجاوز اسم العميل 100 حرف.',
        'customer_phone' => 'يرجى إدخال رقم هاتف صحيح.',
    ]);

    $this->assertDatabaseCount('tickets', 0);
});
