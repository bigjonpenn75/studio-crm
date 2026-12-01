@props(['label', 'value', 'hint' => null])
<div {{ $attributes->class(['rounded-lg border border-slate-200 bg-white p-4 shadow-sm']) }}>
    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-semibold text-slate-900">{{ $value }}</div>
    @if($hint)<div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>@endif
</div>
