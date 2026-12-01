@props(['label' => null, 'for' => null, 'error' => null, 'help' => null])
<div {{ $attributes->class(['space-y-1']) }}>
    @if($label)<label @if($for) for="{{ $for }}" @endif class="block text-sm font-medium text-slate-700">{{ $label }}</label>@endif
    {{ $slot }}
    @if($help)<p class="text-xs text-slate-500">{{ $help }}</p>@endif
    @if($error)<p class="text-xs text-rose-600">{{ $error }}</p>@endif
</div>
