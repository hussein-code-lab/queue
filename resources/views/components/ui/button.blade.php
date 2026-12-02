@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-xl font-bold transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer';

    $variantClasses = match ($variant) {
        'emerald' => 'bg-emerald-500 text-slate-950 shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 focus-visible:ring-emerald-400',
        'secondary' => 'border border-slate-700 bg-slate-800/90 text-slate-200 hover:border-slate-600 hover:bg-slate-800 focus-visible:ring-slate-500',
        'ghost' => 'text-slate-300 hover:bg-slate-800/70 hover:text-white focus-visible:ring-slate-600',
        'danger' => 'bg-rose-500/15 text-rose-300 ring-1 ring-inset ring-rose-500/30 hover:bg-rose-500/25 focus-visible:ring-rose-500',
        default => 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25 hover:bg-indigo-500 focus-visible:ring-indigo-500',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3.5 py-2 text-xs',
        'lg' => 'px-6 py-3.5 text-base',
        default => 'px-4 py-2.5 text-sm',
    };

    $classes = "{$baseClasses} {$variantClasses} {$sizeClasses}";
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
