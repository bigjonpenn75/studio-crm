<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased" x-data="{ nav: false }">
<div class="flex min-h-full">

    {{-- Sidebar (fixed on desktop, slide-over on mobile) --}}
    <div x-show="nav" x-cloak class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="nav = false"></div>
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col bg-slate-900 text-slate-200 transition-transform duration-150 lg:translate-x-0"
           :class="nav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="flex h-14 shrink-0 items-center justify-center border-b border-slate-800 px-6">
            <a href="{{ route('home') }}" wire:navigate class="text-lg font-semibold tracking-tight text-white">{{ config('app.name') }}</a>
        </div>
        <nav class="flex min-h-0 flex-1 flex-col gap-0.5 overflow-y-auto p-3 pb-8 text-sm">
            <x-nav.item :href="route('crm.dashboard')" :active="request()->routeIs('crm.dashboard')" icon="home">Dashboard</x-nav.item>
            <x-nav.item :href="route('crm.artists.index')" :active="request()->routeIs('crm.artists.*')" icon="users">Artists</x-nav.item>

            @if(auth()->user()->isAdmin())
                <x-nav.heading>Admin</x-nav.heading>
                <x-nav.item :href="route('crm.users.index')" :active="request()->routeIs('crm.users.*')" icon="user">Users</x-nav.item>
                <x-nav.item :href="route('crm.settings.index')" :active="request()->routeIs('crm.settings.*')" icon="cog">Settings</x-nav.item>
            @endif
        </nav>
    </aside>

    {{-- Main column --}}
    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4">
            <button class="rounded-md p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden" @click="nav = true" aria-label="Open menu">
                <x-icon name="menu" class="h-6 w-6" />
            </button>
            <h1 class="truncate text-base font-semibold text-slate-900">{{ $title ?? '' }}</h1>
            <div class="ml-auto flex items-center gap-3">
                @if(auth()->user()->canUsePortal())
                    <a href="{{ route('portal.diary') }}" class="text-sm text-emerald-700 hover:underline">My diary</a>
                @endif
                <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button class="text-sm text-slate-500 hover:text-slate-900">Log out</button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-6">
            @if(session('status'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
