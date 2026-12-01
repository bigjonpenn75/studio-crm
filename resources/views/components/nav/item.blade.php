@props(['href', 'active' => false, 'icon' => null])
<a href="{{ $href }}" wire:navigate
   {{ $attributes->class(['flex items-center gap-2.5 rounded-md px-3 py-2 transition', 'bg-emerald-600 text-white' => $active, 'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $active]) }}>
    @if($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0 opacity-80" />@endif
    <span class="truncate">{{ $slot }}</span>
</a>
