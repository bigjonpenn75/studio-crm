<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify it's you · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full flex-col items-center justify-center gap-8 p-4 font-sans antialiased">
<div class="text-2xl font-semibold tracking-tight text-white">{{ config('app.name') }}</div>
<div class="w-full max-w-sm space-y-4 rounded-lg bg-white p-8 shadow-xl">
    <div>
        <h1 class="text-lg font-semibold text-slate-900">Verify it's you</h1>
        @if($noPhone)
            <p class="mt-2 text-sm text-slate-600">Login codes are sent by text message, but there's no mobile number on your account. Ask an administrator to add your mobile under <strong>Users</strong>, then log in again.</p>
        @elseif(! empty($sendError))
            <p class="mt-2 text-sm text-rose-700">{{ $sendError }}</p>
        @else
            <p class="mt-1 text-sm text-slate-500">We've texted a 6-digit code to the mobile ending <strong>{{ $sentTo }}</strong>.</p>
        @endif
    </div>

    @if(session('status'))<div class="rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</div>@endif
    @error('code')<div class="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</div>@enderror

    @if(! $noPhone)
        <form method="post" action="{{ route('mfa.verify') }}" class="space-y-4">
            @csrf
            <x-field label="Code" for="code">
                <x-input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" autofocus required class="py-3 text-center text-2xl tracking-[0.5em]" />
            </x-field>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="trust" value="1" checked class="rounded border-slate-300"> Don't ask again on this device for {{ config('mfa.trust_days') }} days</label>
            <x-button class="w-full" size="lg">Continue</x-button>
        </form>
        <form method="post" action="{{ route('mfa.resend') }}" class="text-center">@csrf<button class="text-sm text-emerald-700 hover:underline">Send a new code</button></form>
    @endif

    <form method="post" action="{{ route('logout') }}" class="text-center">@csrf<button class="text-xs text-slate-500 hover:underline">Log out</button></form>
</div>
</body>
</html>
