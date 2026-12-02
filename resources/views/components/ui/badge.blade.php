@props([
    'color' => 'slate',
    'size' => 'md',
    'dot' => false,
])

@php
    $colorClasses = match ($color) {
        'amber' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
        'sky' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
        'indigo' => 'bg-indigo-500/15 text-indigo-300 ring-indigo-500/30',
        'emerald' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
        'orange' => 'bg-orange-500/15 text-orange-300 ring-orange-500/30',
        'rose' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
        default => 'bg-slate-800/80 text-slate-300 ring-slate-700/60',
    };

    $dotClasses = match ($color) {
        'amber' => 'bg-amber-400',
        'sky' => 'bg-sky-400',
        'indigo' => 'bg-indigo-400',
        'emerald' => 'bg-emerald-400',
        'orange' => 'bg-orange-400',
        'rose' => 'bg-rose-400',
        default => 'bg-slate-400',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-2.5 py-0.5 text-xs',
        'lg' => 'px-4 py-1.5 text-sm',
        default => 'px-3 py-1 text-xs',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-2 rounded-full font-semibold ring-1 ring-inset transition-colors duration-300 {$colorClasses} {$sizeClasses}",
]) }}>
    @if ($dot)
        <span class="h-2 w-2 shrink-0 rounded-full {{ $dotClasses }}"></span>
    @endif

    {{ $slot }}
</span>
