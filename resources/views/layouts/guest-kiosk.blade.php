<!DOCTYPE html>
<html lang="ar" dir="rtl" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Smart Queue'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body class="relative min-h-screen overflow-x-hidden bg-slate-950 font-sans text-slate-100 antialiased selection:bg-emerald-500/30 selection:text-emerald-200">
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -top-40 right-1/4 h-96 w-96 rounded-full bg-indigo-500/10 blur-3xl"></div>
        <div class="absolute -bottom-40 left-1/4 h-96 w-96 rounded-full bg-emerald-500/10 blur-3xl"></div>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col">
        <main class="mx-auto flex w-full max-w-5xl grow flex-col px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

        <footer class="border-t border-slate-900/80 py-5 text-center text-xs text-slate-500">
            <span>نظام إدارة الطوابير الذكية &mdash; تحديث لحظي مباشر</span>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
