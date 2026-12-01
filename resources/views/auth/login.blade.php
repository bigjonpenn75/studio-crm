<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full flex-col items-center justify-center gap-8 p-4 font-sans antialiased">
<div class="text-2xl font-semibold tracking-tight text-white">{{ config('app.name') }}</div>
<form method="post" action="{{ route('login') }}" class="w-full max-w-sm space-y-4 rounded-lg bg-white p-8 shadow-xl">
    @csrf
    <div>
        <h1 class="text-lg font-semibold text-slate-900">Sign in</h1>
        <p class="text-sm text-slate-500">Studio team and artists.</p>
    </div>
    @error('email')<div class="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</div>@enderror
    <x-field label="Email" for="email"><x-input id="email" name="email" type="email" value="{{ old('email') }}" autofocus autocomplete="username" required class="py-3 text-base" /></x-field>
    <x-field label="Password" for="password"><x-input id="password" name="password" type="password" autocomplete="current-password" required class="py-3 text-base" /></x-field>
    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in</label>
    <x-button class="w-full" size="lg">Sign in</x-button>
</form>
</body>
</html>
