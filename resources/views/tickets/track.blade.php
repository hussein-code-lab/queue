@extends('layouts.guest-kiosk')

@section('title', 'تذكرة ' . $ticket->ticket_number . ' — متابعة الدور')

@php
    $trackerConfig = [
        'ticketId' => (int) $ticket->id,
        'ticketUuid' => $ticket->uuid,
        'branchUuid' => $ticket->branch?->uuid,
        'status' => $ticket->status->value,
        'statusLabel' => $ticket->status->label(),
        'statusColor' => $ticket->status->color(),
        'peopleAhead' => $peopleAhead,
        'estimatedWaitMinutes' => $estimatedWaitMinutes,
        'avgServiceMinutes' => (int) ($ticket->service?->avg_service_minutes ?? 10),
        'activeCountersCount' => max(1, $tracking->activeCountersCount),
        'counterName' => $ticket->counter?->name,
    ];
@endphp

@section('content')
    <div
        x-data="liveTicketTracker({{ Js::from($trackerConfig) }})"
        class="mx-auto flex w-full max-w-lg grow flex-col justify-center py-4"
    >
        {{-- Branch & Service Header --}}
        <div class="mb-6 text-center">
            <p class="text-sm font-semibold text-slate-400">
                {{ $ticket->branch?->name }}
            </p>
            <h1 class="mt-1 text-xl font-extrabold text-white">
                {{ $ticket->service?->name }}
            </h1>
        </div>

        {{-- Prominent Visual Alert Banner When Called --}}
        <div
            x-show="status === 'called'"
            @if ($ticket->status->value !== 'called') x-cloak @endif
            x-transition.duration.300ms
            role="alert"
            class="mb-5 flex items-center gap-4 rounded-2xl border border-emerald-500 bg-emerald-500/20 p-4 text-emerald-100 shadow-lg shadow-emerald-500/20"
        >
            <span class="relative flex h-4 w-4 shrink-0">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex h-4 w-4 rounded-full bg-emerald-500"></span>
            </span>

            <div class="grow">
                <p class="text-base font-black text-white">
                    حان دورك الآن! يرجى التوجه إلى الشباك
                </p>
                <p class="mt-0.5 text-sm font-bold text-emerald-300" x-show="counterName">
                    المكتب المخصص: <span x-text="counterName">{{ $ticket->counter?->name }}</span>
                </p>
            </div>
        </div>

        {{-- Main Ticket Card (Turns Emerald-500 when status === 'called') --}}
        <x-ui.card
            padding="lg"
            x-bind:class="status === 'called'
                ? 'border-emerald-500 bg-emerald-500/15 ring-2 ring-emerald-500 shadow-2xl shadow-emerald-500/25'
                : ''"
            class="text-center transition-all duration-500 {{ $ticket->status->value === 'called' ? 'border-emerald-500 bg-emerald-500/15 ring-2 ring-emerald-500 shadow-2xl shadow-emerald-500/25' : '' }}"
        >
            <div class="mb-4 flex items-center justify-center">
                <x-ui.badge
                    :color="$ticket->status->color()"
                    size="lg"
                    dot
                    data-status="{{ $ticket->status->value }}"
                    x-bind:data-status="status"
                    x-bind:class="badgeDynamicClasses()"
                >
                    <span x-text="statusLabel">{{ $ticket->status->label() }}</span>
                </x-ui.badge>
            </div>

            <p class="text-xs font-bold tracking-widest text-slate-400 uppercase">
                رقم التذكرة
            </p>

            <div
                dir="ltr"
                class="my-4 text-6xl font-black tracking-wider transition-colors duration-300 sm:text-7xl"
                x-bind:class="status === 'called' ? 'text-emerald-400' : 'text-white'"
            >
                {{ $ticket->ticket_number }}
            </div>

            <div x-show="counterName" @if (! $ticket->counter) x-cloak @endif class="mt-2">
                <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-500/40 bg-slate-950/70 px-4 py-2 text-sm font-bold text-emerald-300">
                    <span>الشباك:</span>
                    <span x-text="counterName">{{ $ticket->counter?->name }}</span>
                </span>
            </div>

            {{-- Queue Metrics (People Ahead & Estimated Wait) --}}
            <div class="mt-8 grid grid-cols-2 gap-4 border-t border-slate-800/80 pt-6">
                <div class="rounded-2xl border border-slate-800/90 bg-slate-950/70 p-4">
                    <p class="text-xs font-semibold text-slate-400">المنتظرون قبلك</p>
                    <p
                        data-people-ahead
                        x-text="peopleAhead"
                        class="mt-1 text-3xl font-black text-white"
                    >{{ $peopleAhead }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">شخص في الانتظار</p>
                </div>

                <div class="rounded-2xl border border-slate-800/90 bg-slate-950/70 p-4">
                    <p class="text-xs font-semibold text-slate-400">الوقت المتوقع</p>
                    <p
                        data-estimated-minutes
                        x-text="estimatedWaitMinutes"
                        class="mt-1 text-3xl font-black text-indigo-300"
                    >{{ $estimatedWaitMinutes }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">دقيقة تقريباً</p>
                </div>
            </div>
        </x-ui.card>

        {{-- Connection Footer Hint --}}
        <div class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-400">
            <span
                class="h-2 w-2 rounded-full transition-colors"
                x-bind:class="isConnected ? 'bg-emerald-400' : 'bg-amber-400'"
            ></span>
            <span x-text="isConnected ? 'متصل بالتحديث اللحظي المباشر — أبقِ هذه الصفحة مفتوحة' : 'جاري المزامنة اللحظية...'">
                متصل بالتحديث اللحظي المباشر — أبقِ هذه الصفحة مفتوحة
            </span>
        </div>
    </div>
@endsection

@pushOnce('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('liveTicketTracker', (initial) => ({
            ticketId: initial.ticketId,
            ticketUuid: initial.ticketUuid,
            branchUuid: initial.branchUuid,
            status: initial.status,
            statusLabel: initial.statusLabel,
            statusColor: initial.statusColor,
            peopleAhead: initial.peopleAhead,
            estimatedWaitMinutes: initial.estimatedWaitMinutes,
            avgServiceMinutes: initial.avgServiceMinutes,
            activeCountersCount: initial.activeCountersCount,
            counterName: initial.counterName,
            isConnected: true,

            init() {
                if (this.status === 'called') {
                    this.triggerCallAlert();
                }

                this.subscribeToEcho();
            },

            subscribeToEcho() {
                if (!window.Echo) {
                    return;
                }

                window.Echo.channel('ticket.' + this.ticketUuid)
                    .listen('TicketCalled', (event) => {
                        this.applyTicketPayload(event.ticket);
                        this.triggerCallAlert();
                    })
                    .listen('TicketStatusUpdated', (event) => {
                        this.applyTicketPayload(event.ticket);
                    });

                if (this.branchUuid) {
                    window.Echo.channel('branch.' + this.branchUuid)
                        .listen('TicketCalled', (event) => {
                            this.handleBranchProgress(event.ticket, 'waiting');
                        })
                        .listen('TicketStatusUpdated', (event) => {
                            this.handleBranchProgress(event.ticket, event.previous_status);
                        });
                }
            },

            applyTicketPayload(payload) {
                if (!payload) {
                    return;
                }

                this.status = payload.status;
                this.statusLabel = payload.status_label ?? this.statusLabel;
                this.statusColor = payload.status_color ?? this.statusColor;
                this.counterName = payload.counter?.name ?? this.counterName;

                if (this.status !== 'waiting') {
                    this.peopleAhead = 0;
                    this.estimatedWaitMinutes = 0;
                }
            },

            handleBranchProgress(otherTicket, previousStatus) {
                if (!otherTicket || this.status !== 'waiting') {
                    return;
                }

                if (otherTicket.id < this.ticketId && previousStatus === 'waiting' && otherTicket.status !== 'waiting') {
                    this.peopleAhead = Math.max(0, this.peopleAhead - 1);
                    this.estimatedWaitMinutes = Math.ceil(
                        (this.peopleAhead * this.avgServiceMinutes) / Math.max(1, this.activeCountersCount)
                    );
                }
            },

            triggerCallAlert() {
                if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
                    navigator.vibrate([300, 100, 300]);
                }
            },

            badgeDynamicClasses() {
                const map = {
                    amber: 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
                    sky: 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
                    indigo: 'bg-indigo-500/15 text-indigo-300 ring-indigo-500/30',
                    emerald: 'bg-emerald-500/20 text-emerald-200 ring-emerald-400/50',
                    orange: 'bg-orange-500/15 text-orange-300 ring-orange-500/30',
                    rose: 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
                };

                if (this.status === 'called') {
                    return map.emerald;
                }

                return map[this.statusColor] ?? 'bg-slate-800/80 text-slate-300 ring-slate-700/60';
            },
        }));
    });
</script>
@endPushOnce
