<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <meta name="theme-color" content="#0f172a">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <header class="sticky top-0 z-20 bg-slate-900 text-white">
        <div class="mx-auto flex h-14 max-w-5xl items-center gap-3 px-4">
            <a href="{{ route('portal.diary') }}" wire:navigate class="text-sm font-semibold">{{ config('app.name') }}</a>
            <div class="ml-auto flex items-center gap-3 text-sm">
                @if(auth()->user()->canUseCrm())<a href="{{ route('crm.dashboard') }}" class="text-slate-300 hover:text-white">Studio CRM</a>@endif
                <span class="hidden text-slate-300 sm:inline">{{ auth()->user()->first_name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="text-slate-300 hover:text-white">Log out</button></form>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-5xl p-4">
        @if(session('status'))<div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        {{ $slot }}
    </main>
</body>
</html>
