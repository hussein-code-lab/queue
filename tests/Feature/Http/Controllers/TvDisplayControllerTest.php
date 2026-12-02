<?php

declare(strict_types=1);

use App\Models\Branch;
use App\Models\Counter;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use App\Models\Ticket;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    TenantScope::clearTenantId();
});

it('returns 403 when tv_access_token is missing or invalid on show and state endpoints', function (): void {
    $branch = Branch::factory()->create([
        'slug' => 'tv-branch',
        'tv_access_token' => 'valid-secret-tv-token-123456',
    ]);

    get('/tv/tv-branch')->assertForbidden();
    get('/tv/tv-branch?token=wrong-token')->assertForbidden();
    getJson('/tv/tv-branch/state?token=wrong-token')->assertForbidden();
});

it('renders tv display view with 200 when valid tv_access_token is supplied', function (): void {
    $branch = Branch::factory()->create([
        'name' => 'فرع الملك فهد',
        'slug' => 'king-fahd',
        'tv_access_token' => 'valid-secret-tv-token-123456',
    ]);

    get('/tv/king-fahd?token=valid-secret-tv-token-123456')
        ->assertOk()
        ->assertViewIs('tv.display')
        ->assertSee('فرع الملك فهد')
        ->assertSee('تفعيل الصوت وملء الشاشة')
        ->assertSee('lg:grid-cols-[7fr_3fr]', false)
        ->assertSee('animate-pulse', false)
        ->assertSee('window.speechSynthesis', false)
        ->assertSee("window.Echo.channel('branch.' + this.branchUuid)", false)
        ->assertSee('syncStateSilently', false);
});

it('returns json snapshot with latest called ticket and last 4 previously called tickets on state endpoint', function (): void {
    $branch = Branch::factory()->create([
        'slug' => 'sync-branch',
        'tv_access_token' => 'sync-secret-token-999',
    ]);
    $service = Service::factory()->for($branch)->create(['name' => 'خدمة العملاء', 'prefix_code' => 'A']);
    $counter = Counter::factory()->for($branch)->create(['name' => 'شباك ١']);

    foreach (range(1, 5) as $i) {
        Ticket::factory()
            ->for($branch)
            ->for($service)
            ->completed($counter)
            ->create([
                'ticket_number' => sprintf('A-%03d', $i),
                'called_at' => now()->subMinutes(10 - $i),
            ]);
    }

    $latestCalled = Ticket::factory()
        ->for($branch)
        ->for($service)
        ->called($counter)
        ->create([
            'ticket_number' => 'A-006',
            'called_at' => now(),
        ]);

    Ticket::factory()->count(2)->for($branch)->for($service)->create();

    $response = getJson(route('tv.state', [
        'branch' => $branch->slug,
        'token' => 'sync-secret-token-999',
    ]));

    $response->assertOk()
        ->assertJsonPath('branch.uuid', $branch->uuid)
        ->assertJsonPath('current_ticket.uuid', $latestCalled->uuid)
        ->assertJsonPath('current_ticket.ticket_number', 'A-006')
        ->assertJsonPath('current_ticket.counter_name', 'شباك ١')
        ->assertJsonCount(4, 'recent_tickets')
        ->assertJsonPath('recent_tickets.0.ticket_number', 'A-005')
        ->assertJsonPath('recent_tickets.1.ticket_number', 'A-004')
        ->assertJsonPath('recent_tickets.2.ticket_number', 'A-003')
        ->assertJsonPath('recent_tickets.3.ticket_number', 'A-002')
        ->assertJsonPath('waiting_count', 2);
});
