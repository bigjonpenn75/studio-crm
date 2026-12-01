@props(['variant' => 'primary', 'type' => 'submit', 'href' => null, 'size' => 'md'])
@php
$base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-medium transition focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 disabled:opacity-50';
$sizes = ['sm' => 'px-2.5 py-1.5 text-xs', 'md' => 'px-3.5 py-2 text-sm', 'lg' => 'px-5 py-3 text-base'];
$variants = [
    'primary' => 'bg-emerald-600 text-white hover:bg-emerald-700',
    'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
    'danger' => 'bg-rose-600 text-white hover:bg-rose-700',
    'ghost' => 'text-slate-600 hover:bg-slate-100',
];
$class = "$base {$sizes[$size]} {$variants[$variant]}";
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$class]) }}>{{ $slot }}</button>
@endif
