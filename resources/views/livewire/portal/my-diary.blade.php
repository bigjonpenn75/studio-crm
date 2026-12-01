<div class="space-y-4">
    <h1 class="text-xl font-semibold text-slate-900">{{ $artist->name }} · my diary</h1>

    @forelse($days as $date => $bookings)
        <x-card :title="\Carbon\CarbonImmutable::parse($date)->format('l j F')" :padding="false">
            <ul class="divide-y divide-slate-100">
                @foreach($bookings as $b)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <div class="w-24 shrink-0 text-sm font-semibold">{{ $b->starts_at->format('H:i') }}–{{ $b->ends_at->format('H:i') }}</div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ $b->client?->name ?? $b->type->label() }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $b->type->label() }}@if($b->placement) · {{ $b->placement }}@endif</div>
                        </div>
                        <x-badge :color="$b->status->color()">{{ $b->status->label() }}</x-badge>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @empty
        <x-card><x-empty>Nothing in your diary yet.</x-empty></x-card>
    @endforelse
</div>
