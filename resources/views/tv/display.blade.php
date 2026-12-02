@php
    $initialPayload = array_merge($tvState->toArray(), [
        'stateUrl' => route('tv.state', ['branch' => $branch->slug, 'token' => $tvToken]),
        'tvToken' => $tvToken,
    ]);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>شاشة العرض — {{ $branch->name }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body class="h-screen w-screen overflow-hidden bg-slate-950 font-sans text-slate-100 antialiased select-none">
    <div
        x-data="tvDisplayBoard({{ Js::from($initialPayload) }})"
        class="relative flex h-full w-full flex-col"
    >
        {{-- Ambient Background Glow --}}
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -top-48 right-1/4 h-[32rem] w-[32rem] rounded-full bg-emerald-500/10 blur-3xl"></div>
            <div class="absolute -bottom-48 left-1/4 h-[32rem] w-[32rem] rounded-full bg-indigo-500/10 blur-3xl"></div>
        </div>

        {{-- Floating Unlock Audio & Fullscreen Button --}}
        <div
            x-show="!audioUnlocked"
            x-transition.opacity.duration.250ms
            class="fixed bottom-8 left-1/2 z-50 -translate-x-1/2"
        >
            <button
                type="button"
                @click="enableAudioAndFullscreen()"
                class="inline-flex cursor-pointer items-center gap-3 rounded-2xl border border-emerald-400/50 bg-emerald-500 px-7 py-4 text-lg font-black text-slate-950 shadow-2xl shadow-emerald-500/30 transition-transform duration-200 hover:scale-105 hover:bg-emerald-400 focus:outline-none"
            >
                <span class="h-3 w-3 animate-ping rounded-full bg-slate-950"></span>
                <span>تفعيل الصوت وملء الشاشة</span>
            </button>
        </div>

        {{-- Top Status Header --}}
        <header class="relative z-10 flex items-center justify-between border-b border-slate-800/90 bg-slate-900/70 px-8 py-4 backdrop-blur-md">
            <div class="flex items-center gap-4">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-500/15 text-xl font-black text-emerald-400 ring-1 ring-inset ring-emerald-500/30">
                    Q
                </div>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-white">
                        {{ $branch->name }}
                    </h1>
                    <p class="text-xs font-semibold text-slate-400">شاشة النداء الآلي الذكية</p>
                </div>
            </div>

            <div class="flex items-center gap-6">
                <div class="flex items-center gap-2 rounded-full border border-slate-800 bg-slate-950/80 px-4 py-1.5 text-xs font-bold">
                    <span
                        class="h-2.5 w-2.5 rounded-full transition-colors"
                        :class="isConnected ? 'bg-emerald-400' : 'animate-pulse bg-amber-400'"
                    ></span>
                    <span x-text="isConnected ? 'متصل مباشر' : 'إعادة المزامنة...'">متصل مباشر</span>
                </div>

                <div dir="ltr" class="text-2xl font-black tracking-wider text-slate-200" x-text="clockText"></div>
            </div>
        </header>

        {{-- Main 70% / 30% Fullscreen CSS Grid --}}
        <main class="relative z-10 grid grow grid-cols-1 gap-6 p-6 lg:grid-cols-[7fr_3fr] lg:p-8">
            {{-- 70% Active Called Ticket Panel --}}
            <section
                class="flex flex-col items-center justify-center rounded-3xl border bg-slate-900/80 p-8 text-center shadow-2xl backdrop-blur-md transition-all duration-500"
                :class="isPulsing
                    ? 'animate-pulse border-emerald-400 bg-emerald-500/15 ring-4 ring-emerald-500/50 shadow-emerald-500/25'
                    : 'border-slate-800/90 shadow-black/40'"
            >
                <template x-if="currentTicket">
                    <div class="flex w-full flex-col items-center justify-center">
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 px-6 py-2 text-lg font-extrabold text-emerald-300 ring-1 ring-inset ring-emerald-500/40">
                            <span class="h-3 w-3 rounded-full bg-emerald-400" :class="isPulsing ? 'animate-ping' : ''"></span>
                            <span>التذكرة الحالية المناداة</span>
                        </span>

                        <div
                            dir="ltr"
                            data-current-ticket
                            x-text="currentTicket.ticket_number"
                            class="my-8 text-8xl font-black tracking-widest text-white drop-shadow-lg sm:text-9xl xl:text-[10rem]"
                        >{{ $tvState->currentTicket?->ticket_number }}</div>

                        <div class="mt-2 inline-flex flex-wrap items-center justify-center gap-4 rounded-2xl border border-emerald-500/40 bg-slate-950/85 px-10 py-5 shadow-xl">
                            <span class="text-2xl font-bold text-slate-400">يرجى التوجه إلى</span>
                            <span
                                class="text-4xl font-black text-emerald-400 sm:text-5xl"
                                x-text="currentTicket.counter_name || 'الشباك المخصص'"
                            >{{ $tvState->currentTicket?->counter?->name }}</span>
                        </div>

                        <p
                            x-show="currentTicket.service_name"
                            x-text="currentTicket.service_name"
                            class="mt-6 text-xl font-bold text-slate-400"
                        >{{ $tvState->currentTicket?->service?->name }}</p>
                    </div>
                </template>

                <template x-if="!currentTicket">
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <div class="mb-6 flex h-24 w-24 items-center justify-center rounded-3xl border border-slate-800 bg-slate-950 text-4xl font-black text-slate-600">
                            &mdash;
                        </div>
                        <h2 class="text-3xl font-black text-slate-300">بانتظار استدعاء التذكرة التالية</h2>
                        <p class="mt-2 text-lg text-slate-500">يرجى الانتظار في صالة الاستقبال ومتابعة الشاشة</p>
                    </div>
                </template>
            </section>

            {{-- 30% Recent 4 Called Tickets Sidebar --}}
            <aside class="flex flex-col justify-between rounded-3xl border border-slate-800/90 bg-slate-900/75 p-6 shadow-2xl shadow-black/30 backdrop-blur-md">
                <div class="flex grow flex-col">
                    <div class="mb-5 flex items-center justify-between border-b border-slate-800 pb-4">
                        <h2 class="text-xl font-black text-white">آخر الأرقام المناداة</h2>
                        <x-ui.badge color="indigo" size="sm">آخر 4</x-ui.badge>
                    </div>

                    <div class="flex grow flex-col gap-3.5">
                        <template x-for="item in recentTickets" :key="item.uuid">
                            <div class="flex items-center justify-between rounded-2xl border border-slate-800/90 bg-slate-950/75 px-5 py-4 transition-all duration-300">
                                <div>
                                    <div
                                        dir="ltr"
                                        class="text-3xl font-black tracking-wider text-slate-100"
                                        x-text="item.ticket_number"
                                    ></div>
                                    <p
                                        class="mt-0.5 text-xs font-semibold text-slate-400"
                                        x-text="item.service_name || ''"
                                    ></p>
                                </div>

                                <div class="text-left">
                                    <span
                                        class="inline-block rounded-xl bg-slate-800/90 px-3.5 py-1.5 text-base font-extrabold text-emerald-300 ring-1 ring-inset ring-slate-700"
                                        x-text="item.counter_name || '—'"
                                    ></span>
                                </div>
                            </div>
                        </template>

                        <div
                            x-show="recentTickets.length === 0"
                            class="flex grow items-center justify-center rounded-2xl border border-dashed border-slate-800/80 p-6 text-center text-sm font-semibold text-slate-500"
                        >
                            لا توجد أرقام مناداة سابقة حتى الآن
                        </div>
                    </div>
                </div>

                {{-- Waiting Count Footer --}}
                <div class="mt-6 flex items-center justify-between rounded-2xl border border-indigo-500/30 bg-indigo-500/10 px-5 py-4">
                    <span class="text-base font-bold text-indigo-200">المنتظرون بالصالة الآن</span>
                    <span
                        class="text-3xl font-black text-white"
                        x-text="waitingCount"
                    >{{ $tvState->waitingCount }}</span>
                </div>
            </aside>
        </main>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('tvDisplayBoard', (initial) => ({
                branchUuid: initial.branch.uuid,
                stateUrl: initial.stateUrl,
                tvToken: initial.tvToken,
                currentTicket: initial.current_ticket,
                recentTickets: (initial.recent_tickets || []).slice(0, 4),
                waitingCount: initial.waiting_count || 0,
                audioUnlocked: false,
                audioCtx: null,
                isPulsing: false,
                pulseTimer: null,
                isConnected: true,
                hadDisconnect: false,
                clockText: '',

                init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);

                    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
                        window.speechSynthesis.getVoices();
                    }

                    this.subscribeToEcho();
                    this.bindConnectionResilience();
                },

                updateClock() {
                    const now = new Date();
                    this.clockText = now.toLocaleTimeString('en-GB', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                    });
                },

                async enableAudioAndFullscreen() {
                    try {
                        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                        if (AudioContextClass) {
                            this.audioCtx = this.audioCtx || new AudioContextClass();
                            if (this.audioCtx.state === 'suspended') {
                                await this.audioCtx.resume();
                            }
                        }
                    } catch (_) {
                        // Ignore audio init restriction errors.
                    }

                    try {
                        if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                            await document.documentElement.requestFullscreen();
                        }
                    } catch (_) {
                        // Fullscreen may be blocked in embedded previews; audio still works.
                    }

                    this.audioUnlocked = true;
                    await this.playDualChime();
                },

                subscribeToEcho() {
                    if (!window.Echo || !this.branchUuid) {
                        return;
                    }

                    window.Echo.channel('branch.' + this.branchUuid)
                        .listen('TicketIssued', () => {
                            this.waitingCount += 1;
                        })
                        .listen('TicketCalled', (event) => {
                            this.handleTicketCalled(event.ticket, Boolean(event.is_recall));
                        })
                        .listen('TicketStatusUpdated', (event) => {
                            this.handleTicketStatusUpdated(event.ticket, event.previous_status);
                        });
                },

                bindConnectionResilience() {
                    window.addEventListener('offline', () => {
                        this.isConnected = false;
                        this.hadDisconnect = true;
                    });

                    window.addEventListener('online', () => {
                        this.isConnected = true;
                        this.syncStateSilently();
                    });

                    const pusherConnection = window.Echo?.connector?.pusher?.connection;
                    if (!pusherConnection || typeof pusherConnection.bind !== 'function') {
                        return;
                    }

                    pusherConnection.bind('state_change', (states) => {
                        const current = states?.current;

                        if (current === 'connected') {
                            this.isConnected = true;

                            if (this.hadDisconnect) {
                                this.hadDisconnect = false;
                                this.syncStateSilently();
                            }
                        } else if (['unavailable', 'disconnected', 'failed', 'connecting'].includes(current)) {
                            this.isConnected = false;
                            this.hadDisconnect = true;
                        }
                    });
                },

                async syncStateSilently() {
                    try {
                        const response = await fetch(this.stateUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-TV-Token': this.tvToken,
                            },
                        });

                        if (!response.ok) {
                            return;
                        }

                        const snapshot = await response.json();
                        this.currentTicket = snapshot.current_ticket ?? null;
                        this.recentTickets = (snapshot.recent_tickets ?? []).slice(0, 4);
                        this.waitingCount = snapshot.waiting_count ?? 0;
                        this.isConnected = true;
                    } catch (_) {
                        // Silent background sync on transient reconnects.
                    }
                },

                handleTicketCalled(rawTicket, isRecall) {
                    if (!rawTicket) {
                        return;
                    }

                    const formatted = {
                        uuid: rawTicket.uuid,
                        ticket_number: rawTicket.ticket_number,
                        status: rawTicket.status,
                        status_label: rawTicket.status_label,
                        status_color: rawTicket.status_color,
                        service_name: rawTicket.service?.name ?? null,
                        counter_name: rawTicket.counter?.name ?? null,
                        called_at: rawTicket.called_at,
                    };

                    if (this.currentTicket && this.currentTicket.uuid !== formatted.uuid) {
                        const previous = this.currentTicket;
                        this.recentTickets = [
                            previous,
                            ...this.recentTickets.filter((item) => item.uuid !== previous.uuid && item.uuid !== formatted.uuid),
                        ].slice(0, 4);
                    } else {
                        this.recentTickets = this.recentTickets
                            .filter((item) => item.uuid !== formatted.uuid)
                            .slice(0, 4);
                    }

                    if (!isRecall) {
                        this.waitingCount = Math.max(0, this.waitingCount - 1);
                    }

                    this.currentTicket = formatted;
                    this.triggerPulseAndVoice(formatted);
                },

                handleTicketStatusUpdated(rawTicket, previousStatus) {
                    if (!rawTicket) {
                        return;
                    }

                    if (previousStatus === 'waiting' && rawTicket.status !== 'waiting') {
                        this.waitingCount = Math.max(0, this.waitingCount - 1);
                    } else if (previousStatus !== 'waiting' && rawTicket.status === 'waiting') {
                        this.waitingCount += 1;
                    }

                    if (this.currentTicket && this.currentTicket.uuid === rawTicket.uuid) {
                        if (['completed', 'skipped', 'cancelled', 'waiting'].includes(rawTicket.status)) {
                            if (rawTicket.status === 'completed') {
                                const finished = this.currentTicket;
                                this.recentTickets = [
                                    finished,
                                    ...this.recentTickets.filter((item) => item.uuid !== finished.uuid),
                                ].slice(0, 4);
                            }
                            this.currentTicket = null;
                        } else {
                            this.currentTicket.status = rawTicket.status;
                        }
                    }
                },

                async triggerPulseAndVoice(ticket) {
                    this.isPulsing = true;
                    if (this.pulseTimer) {
                        clearTimeout(this.pulseTimer);
                    }
                    this.pulseTimer = setTimeout(() => {
                        this.isPulsing = false;
                    }, 6000);

                    if (!this.audioUnlocked) {
                        return;
                    }

                    await this.playDualChime();
                    this.speakTicketInArabic(ticket.ticket_number, ticket.counter_name);
                },

                playDualChime() {
                    return new Promise((resolve) => {
                        if (!this.audioCtx) {
                            resolve();
                            return;
                        }

                        try {
                            const now = this.audioCtx.currentTime;
                            const playTone = (frequency, startTime, duration) => {
                                const osc = this.audioCtx.createOscillator();
                                const gain = this.audioCtx.createGain();

                                osc.type = 'sine';
                                osc.frequency.setValueAtTime(frequency, startTime);

                                gain.gain.setValueAtTime(0.001, startTime);
                                gain.gain.exponentialRampToValueAtTime(0.3, startTime + 0.04);
                                gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);

                                osc.connect(gain);
                                gain.connect(this.audioCtx.destination);

                                osc.start(startTime);
                                osc.stop(startTime + duration);
                            };

                            playTone(659.25, now, 0.38);
                            playTone(523.25, now + 0.36, 0.52);

                            setTimeout(resolve, 900);
                        } catch (_) {
                            resolve();
                        }
                    });
                },

                speakTicketInArabic(ticketNumber, counterName) {
                    if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
                        return;
                    }

                    try {
                        window.speechSynthesis.cancel();

                        const readableNumber = String(ticketNumber || '').replace('-', ' ');
                        const text = counterName
                            ? `تذكرة رقم ${readableNumber}، يرجى التوجه إلى ${counterName}`
                            : `تذكرة رقم ${readableNumber}`;

                        const utterance = new SpeechSynthesisUtterance(text);
                        utterance.lang = 'ar-SA';
                        utterance.rate = 0.92;

                        const voices = window.speechSynthesis.getVoices();
                        const arabicVoice = voices.find((voice) => voice.lang && voice.lang.toLowerCase().startsWith('ar'));
                        if (arabicVoice) {
                            utterance.voice = arabicVoice;
                        }

                        window.speechSynthesis.speak(utterance);
                    } catch (_) {
                        // Speech synthesis fallback ignored cleanly.
                    }
                },
            }));
        });
    </script>
</body>
</html>
