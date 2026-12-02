@php
    $workspacePayload = array_merge($workspace->toArray(), [
        'counterId' => (int) $counter->id,
        'branchUuid' => $counter->branch?->uuid,
        'callNextUrl' => route('counters.call_next', $counter),
        'updateStatusUrlTemplate' => route('counters.tickets.update_status', [$counter, '__TICKET_UUID__']),
    ]);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $counter->name }} — لوحة عمل الشباك</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased selection:bg-indigo-500/30">
    <div
        x-data="counterWorkspace({{ Js::from($workspacePayload) }})"
        class="flex min-h-screen flex-col"
    >
        {{-- Workspace Top Navigation Bar --}}
        <header class="border-b border-slate-800/90 bg-slate-900/80 px-4 py-4 backdrop-blur-md sm:px-8">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/15 text-lg font-black text-indigo-300 ring-1 ring-inset ring-indigo-500/30">
                        #
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl font-black text-white sm:text-2xl">{{ $counter->name }}</h1>
                            <x-ui.badge color="emerald" size="sm" dot>نشط</x-ui.badge>
                        </div>
                        <p class="text-xs font-semibold text-slate-400">
                            {{ $counter->branch?->name }} &mdash; الموظف: {{ auth()->user()?->name }}
                        </p>
                    </div>
                </div>

                {{-- Quick Daily Counters --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-slate-800 bg-slate-950/80 px-4 py-2 text-center">
                        <span class="block text-[11px] font-semibold text-slate-400">في الانتظار</span>
                        <span class="text-lg font-black text-amber-300" x-text="waitingTickets.length">{{ $workspace->waitingTickets->count() }}</span>
                    </div>

                    <div class="rounded-xl border border-slate-800 bg-slate-950/80 px-4 py-2 text-center">
                        <span class="block text-[11px] font-semibold text-slate-400">مؤجلة اليوم</span>
                        <span class="text-lg font-black text-orange-300" x-text="skippedTickets.length">{{ $workspace->skippedTickets->count() }}</span>
                    </div>

                    <div class="rounded-xl border border-slate-800 bg-slate-950/80 px-4 py-2 text-center">
                        <span class="block text-[11px] font-semibold text-slate-400">أُنجز اليوم</span>
                        <span class="text-lg font-black text-emerald-400" x-text="completedTodayCount">{{ $workspace->completedTodayCount }}</span>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Operator Console --}}
        <main class="mx-auto grid w-full max-w-7xl grow grid-cols-1 gap-6 px-4 py-6 sm:px-8 lg:grid-cols-12">
            {{-- Right/Main Column (7 cols): Current Ticket + Live Timer + 5 Control Buttons --}}
            <section class="flex flex-col gap-5 lg:col-span-7">
                {{-- Feedback / Error Banner --}}
                <div
                    x-show="feedbackMessage"
                    x-cloak
                    x-transition.opacity.duration.200ms
                    class="flex items-center justify-between rounded-2xl border px-5 py-3.5 text-sm font-bold"
                    :class="feedbackType === 'error'
                        ? 'border-rose-500/40 bg-rose-500/15 text-rose-200'
                        : 'border-emerald-500/40 bg-emerald-500/15 text-emerald-200'"
                >
                    <span x-text="feedbackMessage"></span>
                    <button type="button" @click="feedbackMessage = null" class="text-xs opacity-75 hover:opacity-100">&#10005;</button>
                </div>

                {{-- Active Ticket Card --}}
                <x-ui.card padding="lg" class="flex grow flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-800/80 pb-4">
                            <span class="text-sm font-bold text-slate-400">التذكرة الحالية على الشباك</span>

                            <template x-if="currentTicket">
                                <span
                                    class="inline-flex items-center gap-2 rounded-full px-3.5 py-1 text-xs font-bold ring-1 ring-inset"
                                    :class="currentTicket.status === 'serving'
                                        ? 'bg-indigo-500/20 text-indigo-200 ring-indigo-500/40'
                                        : 'bg-sky-500/20 text-sky-200 ring-sky-500/40'"
                                    x-text="currentTicket.status_label"
                                ></span>
                            </template>
                        </div>

                        {{-- Active Ticket Details --}}
                        <template x-if="currentTicket">
                            <div class="py-8 text-center">
                                <p class="text-sm font-bold text-indigo-300" x-text="currentTicket.service_name || ''"></p>

                                <div
                                    dir="ltr"
                                    data-current-ticket
                                    x-text="currentTicket.ticket_number"
                                    class="my-3 text-7xl font-black tracking-wider text-white sm:text-8xl"
                                >{{ $workspace->counter->currentTicket?->ticket_number }}</div>

                                {{-- Customer Info (if provided) --}}
                                <div
                                    x-show="currentTicket.customer_name || currentTicket.customer_phone"
                                    class="mt-3 inline-flex flex-wrap items-center justify-center gap-3 rounded-xl border border-slate-800 bg-slate-950/75 px-4 py-2 text-xs font-semibold text-slate-300"
                                >
                                    <span x-show="currentTicket.customer_name" x-text="currentTicket.customer_name"></span>
                                    <span x-show="currentTicket.customer_phone" dir="ltr" class="text-slate-400" x-text="currentTicket.customer_phone"></span>
                                </div>

                                {{-- Live Service Duration Timer --}}
                                <div class="mx-auto mt-6 max-w-xs rounded-2xl border border-slate-800 bg-slate-950/90 px-6 py-4">
                                    <p
                                        class="text-xs font-bold text-slate-400"
                                        x-text="currentTicket.status === 'serving' ? 'مدة خدمة العميل الحالي' : 'الوقت منذ النداء'"
                                    ></p>
                                    <div
                                        dir="ltr"
                                        data-service-timer
                                        x-text="elapsedTimerText"
                                        class="mt-1 font-mono text-4xl font-black tracking-widest"
                                        :class="currentTicket.status === 'serving' ? 'text-emerald-400' : 'text-amber-300'"
                                    >00:00</div>
                                </div>
                            </div>
                        </template>

                        {{-- Idle Counter State --}}
                        <template x-if="!currentTicket">
                            <div class="flex flex-col items-center justify-center py-14 text-center">
                                <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border border-slate-800 bg-slate-950 text-2xl font-black text-slate-600">
                                    &mdash;
                                </div>
                                <h2 class="text-xl font-black text-slate-300">لا توجد تذكرة نشطة على الشباك حالياً</h2>
                                <p class="mt-1 text-sm text-slate-500">اضغط على «استدعاء التالي» لسحب أقدم عميل منتظر في الطابور.</p>
                            </div>
                        </template>
                    </div>

                    {{-- AJAX Action Controls --}}
                    <div class="mt-6 flex flex-col gap-3 border-t border-slate-800/80 pt-6">
                        {{-- Primary: Call Next --}}
                        <x-ui.button
                            type="button"
                            variant="emerald"
                            size="lg"
                            @click="callNextTicket()"
                            x-bind:disabled="isBusy"
                            class="w-full py-4 text-lg"
                        >
                            <span>استدعاء التالي</span>
                            <span class="rounded-lg bg-slate-950/20 px-2.5 py-0.5 text-xs font-extrabold" x-text="'(' + waitingTickets.length + ')'"></span>
                        </x-ui.button>

                        {{-- Secondary Ticket Lifecycle Controls --}}
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <x-ui.button
                                type="button"
                                variant="primary"
                                @click="updateCurrentTicketStatus('serving')"
                                x-bind:disabled="isBusy || !currentTicket || currentTicket.status !== 'called'"
                            >
                                بدء الخدمة
                            </x-ui.button>

                            <x-ui.button
                                type="button"
                                variant="secondary"
                                @click="updateCurrentTicketStatus('recall')"
                                x-bind:disabled="isBusy || !currentTicket || currentTicket.status !== 'called'"
                            >
                                إعادة النداء
                            </x-ui.button>

                            <x-ui.button
                                type="button"
                                variant="danger"
                                @click="updateCurrentTicketStatus('skipped')"
                                x-bind:disabled="isBusy || !currentTicket || currentTicket.status !== 'called'"
                            >
                                تأجيل
                            </x-ui.button>

                            <x-ui.button
                                type="button"
                                variant="secondary"
                                @click="updateCurrentTicketStatus('completed')"
                                x-bind:disabled="isBusy || !currentTicket || currentTicket.status !== 'serving'"
                            >
                                إنهاء الخدمة
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            </section>

            {{-- Left Column (5 cols): Waiting Queue & Skipped Today --}}
            <aside class="flex flex-col gap-6 lg:col-span-5">
                {{-- Live Waiting List --}}
                <x-ui.card padding="md" class="flex flex-col">
                    <x-slot:header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-black text-white">قائمة المنتظرين في الفرع</h2>
                            <x-ui.badge color="amber" size="sm">
                                <span x-text="waitingTickets.length"></span> منتظر
                            </x-ui.badge>
                        </div>
                    </x-slot:header>

                    <div class="flex max-h-80 flex-col gap-2.5 overflow-y-auto pl-1">
                        <template x-for="(ticket, index) in waitingTickets" :key="ticket.uuid">
                            <div class="flex items-center justify-between rounded-xl border border-slate-800/90 bg-slate-950/70 px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-800 text-xs font-bold text-slate-400"
                                        x-text="index + 1"
                                    ></span>
                                    <div>
                                        <span dir="ltr" class="text-lg font-black text-white" x-text="ticket.ticket_number"></span>
                                        <p class="text-xs text-slate-400" x-text="ticket.service_name || ''"></p>
                                    </div>
                                </div>

                                <span
                                    x-show="ticket.customer_name"
                                    x-text="ticket.customer_name"
                                    class="max-w-28 truncate text-xs font-semibold text-slate-400"
                                ></span>
                            </div>
                        </template>

                        <div
                            x-show="waitingTickets.length === 0"
                            class="py-8 text-center text-sm font-semibold text-slate-500"
                        >
                            لا يوجد عملاء في قائمة الانتظار حالياً
                        </div>
                    </div>
                </x-ui.card>

                {{-- Skipped Tickets Today (Quick Recall) --}}
                <x-ui.card padding="md" class="flex flex-col">
                    <x-slot:header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-black text-white">التذاكر المؤجلة اليوم</h2>
                            <x-ui.badge color="orange" size="sm">
                                <span x-text="skippedTickets.length"></span>
                            </x-ui.badge>
                        </div>
                    </x-slot:header>

                    <div class="flex max-h-60 flex-col gap-2.5 overflow-y-auto pl-1">
                        <template x-for="skipped in skippedTickets" :key="skipped.uuid">
                            <div class="flex items-center justify-between rounded-xl border border-slate-800/90 bg-slate-950/70 px-4 py-3">
                                <div>
                                    <span dir="ltr" class="text-base font-black text-orange-300" x-text="skipped.ticket_number"></span>
                                    <p class="text-xs text-slate-400" x-text="skipped.service_name || ''"></p>
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    @click="updateTicketByUuid(skipped.uuid, 'recall')"
                                    x-bind:disabled="isBusy || Boolean(currentTicket)"
                                >
                                    إعادة النداء
                                </x-ui.button>
                            </div>
                        </template>

                        <div
                            x-show="skippedTickets.length === 0"
                            class="py-6 text-center text-xs font-semibold text-slate-500"
                        >
                            لا توجد تذاكر مؤجلة اليوم
                        </div>
                    </div>
                </x-ui.card>
            </aside>
        </main>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('counterWorkspace', (initial) => ({
                counterId: initial.counterId,
                branchUuid: initial.branchUuid,
                callNextUrl: initial.callNextUrl,
                updateStatusUrlTemplate: initial.updateStatusUrlTemplate,
                currentTicket: initial.current_ticket,
                waitingTickets: initial.waiting_tickets || [],
                skippedTickets: initial.skipped_tickets || [],
                completedTodayCount: initial.completed_today_count || 0,
                isBusy: false,
                feedbackMessage: null,
                feedbackType: 'success',
                elapsedTimerText: '00:00',

                init() {
                    this.refreshElapsedTimer();
                    setInterval(() => this.refreshElapsedTimer(), 1000);
                    this.subscribeToEcho();
                },

                csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                },

                refreshElapsedTimer() {
                    if (!this.currentTicket) {
                        this.elapsedTimerText = '00:00';
                        return;
                    }

                    const anchorIso = this.currentTicket.status === 'serving'
                        ? (this.currentTicket.serving_at || this.currentTicket.called_at)
                        : this.currentTicket.called_at;

                    if (!anchorIso) {
                        this.elapsedTimerText = '00:00';
                        return;
                    }

                    const diffSeconds = Math.max(0, Math.floor((Date.now() - Date.parse(anchorIso)) / 1000));
                    const hours = Math.floor(diffSeconds / 3600);
                    const minutes = Math.floor((diffSeconds % 3600) / 60);
                    const seconds = diffSeconds % 60;

                    const pad = (num) => String(num).padStart(2, '0');

                    this.elapsedTimerText = hours > 0
                        ? `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`
                        : `${pad(minutes)}:${pad(seconds)}`;
                },

                applyWorkspaceSnapshot(workspace) {
                    if (!workspace) {
                        return;
                    }

                    this.currentTicket = workspace.current_ticket ?? null;
                    this.waitingTickets = workspace.waiting_tickets ?? [];
                    this.skippedTickets = workspace.skipped_tickets ?? [];
                    this.completedTodayCount = workspace.completed_today_count ?? this.completedTodayCount;
                    this.refreshElapsedTimer();
                },

                async callNextTicket() {
                    if (this.isBusy) {
                        return;
                    }

                    this.isBusy = true;
                    this.feedbackMessage = null;

                    try {
                        const response = await fetch(this.callNextUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                            body: JSON.stringify({}),
                        });

                        const payload = await response.json();

                        if (!response.ok) {
                            this.feedbackType = 'error';
                            this.feedbackMessage = payload.message || 'تعذر استدعاء التذكرة التالية.';
                            return;
                        }

                        this.applyWorkspaceSnapshot(payload.workspace);
                        this.feedbackType = 'success';
                        this.feedbackMessage = payload.message || null;
                    } catch (_) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = 'تعذر الاتصال بالخادم، يرجى المحاولة مرة أخرى.';
                    } finally {
                        this.isBusy = false;
                    }
                },

                async updateCurrentTicketStatus(status) {
                    if (!this.currentTicket) {
                        return;
                    }

                    await this.updateTicketByUuid(this.currentTicket.uuid, status);
                },

                async updateTicketByUuid(ticketUuid, status) {
                    if (this.isBusy || !ticketUuid) {
                        return;
                    }

                    this.isBusy = true;
                    this.feedbackMessage = null;

                    const url = this.updateStatusUrlTemplate.replace('__TICKET_UUID__', ticketUuid);

                    try {
                        const response = await fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                            body: JSON.stringify({ status }),
                        });

                        const payload = await response.json();

                        if (!response.ok) {
                            this.feedbackType = 'error';
                            this.feedbackMessage = payload.errors?.status?.[0] || payload.message || 'تعذر تحديث حالة التذكرة.';
                            return;
                        }

                        this.applyWorkspaceSnapshot(payload.workspace);
                        this.feedbackType = 'success';
                        this.feedbackMessage = payload.message || null;
                    } catch (_) {
                        this.feedbackType = 'error';
                        this.feedbackMessage = 'تعذر الاتصال بالخادم، يرجى المحاولة مرة أخرى.';
                    } finally {
                        this.isBusy = false;
                    }
                },

                subscribeToEcho() {
                    if (!window.Echo || !this.branchUuid) {
                        return;
                    }

                    const normalizeBroadcastTicket = (raw) => ({
                        id: raw.id,
                        uuid: raw.uuid,
                        ticket_number: raw.ticket_number,
                        sequence_no: raw.sequence_no,
                        status: raw.status,
                        status_label: raw.status_label,
                        status_color: raw.status_color,
                        customer_name: null,
                        customer_phone: null,
                        service_name: raw.service?.name ?? null,
                        prefix_code: raw.service?.prefix_code ?? null,
                        counter_id: raw.counter?.id ?? null,
                        called_at: raw.called_at,
                        serving_at: raw.serving_at,
                        created_at: raw.created_at,
                    });

                    window.Echo.channel('branch.' + this.branchUuid)
                        .listen('TicketIssued', (event) => {
                            if (!event?.ticket) {
                                return;
                            }

                            const incoming = normalizeBroadcastTicket(event.ticket);
                            if (!this.waitingTickets.some((item) => item.uuid === incoming.uuid)) {
                                this.waitingTickets.push(incoming);
                            }
                        })
                        .listen('TicketCalled', (event) => {
                            if (!event?.ticket) {
                                return;
                            }

                            const incoming = normalizeBroadcastTicket(event.ticket);
                            this.waitingTickets = this.waitingTickets.filter((item) => item.uuid !== incoming.uuid);
                            this.skippedTickets = this.skippedTickets.filter((item) => item.uuid !== incoming.uuid);
                        })
                        .listen('TicketStatusUpdated', (event) => {
                            if (!event?.ticket) {
                                return;
                            }

                            const incoming = normalizeBroadcastTicket(event.ticket);
                            this.waitingTickets = this.waitingTickets.filter((item) => item.uuid !== incoming.uuid);

                            if (incoming.status === 'skipped') {
                                if (!this.skippedTickets.some((item) => item.uuid === incoming.uuid)) {
                                    this.skippedTickets.unshift(incoming);
                                }
                            } else {
                                this.skippedTickets = this.skippedTickets.filter((item) => item.uuid !== incoming.uuid);
                            }
                        });
                },
            }));
        });
    </script>
</body>
</html>
