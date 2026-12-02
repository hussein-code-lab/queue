@props([
    'padding' => 'md',
    'interactive' => false,
])

@php
    $paddingClasses = match ($padding) {
        'none' => '',
        'sm' => 'p-4',
        'lg' => 'p-7 sm:p-9',
        default => 'p-5 sm:p-6',
    };

    $interactiveClasses = $interactive
        ? 'cursor-pointer transition-all duration-200 hover:-translate-y-0.5 hover:border-indigo-500/60 hover:bg-slate-900 hover:shadow-indigo-500/10 focus-within:ring-2 focus-within:ring-indigo-500/60'
        : '';
@endphp

<div {{ $attributes->merge([
    'class' => "rounded-2xl border border-slate-800/90 bg-slate-900/75 shadow-xl shadow-black/25 backdrop-blur-md {$paddingClasses} {$interactiveClasses}",
]) }}>
    @isset($header)
        <div class="mb-4 border-b border-slate-800/80 pb-4">
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="mt-5 border-t border-slate-800/80 pt-4">
            {{ $footer }}
        </div>
    @endisset
</div>
