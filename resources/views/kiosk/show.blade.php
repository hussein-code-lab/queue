@extends('layouts.guest-kiosk')

@section('title', $branch->name . ' — حجز تذكرة')

@php
    $servicesPayload = $services->map(fn ($service) => [
        'id' => $service->id,
        'name' => $service->name,
        'prefix_code' => $service->prefix_code,
        'avg_service_minutes' => $service->avg_service_minutes,
    ])->values();

    $initialServiceId = old('service_id') !== null ? (int) old('service_id') : null;
@endphp

@section('content')
    <div
        x-data="kioskBooking({
            services: {{ Js::from($servicesPayload) }},
            initialServiceId: {{ Js::from($initialServiceId) }},
            hasErrors: {{ Js::from($errors->any()) }},
        })"
        @keydown.escape.window="closeModal()"
        class="flex grow flex-col justify-center py-4"
    >
        {{-- Branch Header --}}
        <header class="mb-10 text-center">
            <div class="mb-4 flex justify-center">
                <x-ui.badge color="indigo" size="lg" dot>
                    استقبال العملاء الذكي
                </x-ui.badge>
            </div>

            <h1 class="text-3xl font-black tracking-tight text-white sm:text-5xl">
                {{ $branch->name }}
            </h1>

            <p class="mx-auto mt-3 max-w-xl text-base text-slate-400 sm:text-lg">
                اختر الخدمة المطلوبة من البطاقات أدناه لإصدار تذكرتك الرقمية ومتابعة دورك مباشرة عبر هاتفك.
            </p>
        </header>

        {{-- General / Service Validation Alert --}}
        @if ($errors->has('service_id') || $errors->has('status'))
            <div class="mx-auto mb-6 w-full max-w-2xl rounded-2xl border border-rose-500/40 bg-rose-500/10 px-5 py-4 text-sm text-rose-200">
                {{ $errors->first('service_id') ?: $errors->first('status') }}
            </div>
        @endif

        {{-- Interactive Service Cards Grid --}}
        @if ($services->isEmpty())
            <x-ui.card padding="lg" class="mx-auto max-w-lg text-center">
                <p class="text-lg font-bold text-slate-300">لا توجد خدمات نشطة متاحة في هذا الفرع حالياً.</p>
                <p class="mt-2 text-sm text-slate-500">يرجى مراجعة موظف الاستقبال للمساعدة.</p>
            </x-ui.card>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <button
                        type="button"
                        @click="selectService({{ $service->id }})"
                        class="group text-right focus:outline-none"
                    >
                        <x-ui.card padding="lg" interactive class="flex h-full flex-col justify-between">
                            <div>
                                <div class="mb-5 flex items-center justify-between gap-3">
                                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-500/15 text-lg font-black text-indigo-300 ring-1 ring-inset ring-indigo-500/30 transition-colors group-hover:bg-indigo-500 group-hover:text-white">
                                        {{ $service->prefix_code }}
                                    </span>

                                    <x-ui.badge color="slate" size="sm">
                                        ~ {{ $service->avg_service_minutes }} دقائق
                                    </x-ui.badge>
                                </div>

                                <h2 class="text-xl font-extrabold text-white transition-colors group-hover:text-indigo-200 sm:text-2xl">
                                    {{ $service->name }}
                                </h2>
                            </div>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-800/80 pt-4 text-sm font-semibold text-indigo-400 group-hover:text-indigo-300">
                                <span>احجز تذكرتك الآن</span>
                                <span aria-hidden="true" class="transition-transform duration-200 group-hover:-translate-x-1">&larr;</span>
                            </div>
                        </x-ui.card>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Booking Modal --}}
        <div
            x-show="isModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
        >
            {{-- Backdrop --}}
            <div
                x-show="isModalOpen"
                x-transition.opacity.duration.200ms
                @click="closeModal()"
                class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
            ></div>

            {{-- Modal Panel --}}
            <div
                x-show="isModalOpen"
                x-transition.scale.origin.center.duration.200ms
                class="relative z-10 w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-2xl shadow-black/60 sm:p-8"
            >
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div>
                        <x-ui.badge color="indigo" size="sm">
                            رمز الخدمة: <span x-text="selectedService?.prefix_code" class="font-black"></span>
                        </x-ui.badge>
                        <h3 class="mt-2 text-2xl font-black text-white" x-text="selectedService?.name"></h3>
                        <p class="mt-1 text-xs text-slate-400">
                            بيانات التواصل اختيارية وتُستخدم لمناداتك أو تنبيهك عند اقتراب دورك.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="closeModal()"
                        aria-label="إغلاق"
                        class="rounded-xl p-2 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white"
                    >
                        &#10005;
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('kiosk.store', $branch) }}"
                    @submit="isSubmitting = true"
                    class="flex flex-col gap-5"
                >
                    @csrf
                    <input type="hidden" name="service_id" :value="selectedService?.id ?? ''">

                    <div>
                        <label for="customer_name" class="mb-2 block text-sm font-bold text-slate-300">
                            الاسم الكريم <span class="text-xs font-normal text-slate-500">(اختياري)</span>
                        </label>
                        <input
                            id="customer_name"
                            name="customer_name"
                            type="text"
                            maxlength="100"
                            value="{{ old('customer_name') }}"
                            placeholder="مثال: محمد العبدالله"
                            class="w-full rounded-xl border border-slate-700/90 bg-slate-950/90 px-4 py-3 text-sm text-white placeholder-slate-500 transition-colors focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
                        >
                        @error('customer_name')
                            <p class="mt-1.5 text-xs font-semibold text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="customer_phone" class="mb-2 block text-sm font-bold text-slate-300">
                            رقم الجوال <span class="text-xs font-normal text-slate-500">(اختياري)</span>
                        </label>
                        <input
                            id="customer_phone"
                            name="customer_phone"
                            type="tel"
                            dir="ltr"
                            inputmode="tel"
                            value="{{ old('customer_phone') }}"
                            placeholder="+966501234567"
                            class="w-full rounded-xl border border-slate-700/90 bg-slate-950/90 px-4 py-3 text-left text-sm text-white placeholder-slate-500 transition-colors focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
                        >
                        @error('customer_phone')
                            <p class="mt-1.5 text-xs font-semibold text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <x-ui.button
                            type="button"
                            variant="secondary"
                            size="lg"
                            @click="closeModal()"
                            class="w-full sm:w-auto"
                        >
                            إلغاء
                        </x-ui.button>

                        <x-ui.button
                            type="submit"
                            variant="emerald"
                            size="lg"
                            x-bind:disabled="isSubmitting"
                            class="w-full sm:grow"
                        >
                            <span x-show="!isSubmitting">إصدار التذكرة الآن</span>
                            <span x-show="isSubmitting" x-cloak>جاري إصدار التذكرة...</span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@pushOnce('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('kioskBooking', ({ services, initialServiceId, hasErrors }) => ({
            services,
            selectedService: null,
            isModalOpen: false,
            isSubmitting: false,

            init() {
                if (initialServiceId) {
                    const matched = this.services.find((service) => service.id === initialServiceId);
                    if (matched) {
                        this.selectedService = matched;
                        this.isModalOpen = Boolean(hasErrors);
                    }
                }
            },

            selectService(serviceId) {
                const matched = this.services.find((service) => service.id === serviceId);
                if (!matched) {
                    return;
                }

                this.selectedService = matched;
                this.isSubmitting = false;
                this.isModalOpen = true;
            },

            closeModal() {
                if (this.isSubmitting) {
                    return;
                }

                this.isModalOpen = false;
            },
        }));
    });
</script>
@endPushOnce
