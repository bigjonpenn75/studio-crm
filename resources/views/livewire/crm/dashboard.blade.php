<div class="space-y-4">
    <x-page-header title="Dashboard" :subtitle="$today->format('l j F Y')" />

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Artists in today" :value="$working->filter(fn ($w) => $w['windows'])->count().' / '.$working->count()" />
        <x-stat label="Bookings today" :value="$todays->count()" />
        <x-stat label="Confirmed ahead" :value="$upcomingCount" hint="From tomorrow onwards" />
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-card title="Today's bookings" :padding="false">
            @if($todays->isEmpty())
                <x-empty>Nothing booked today.</x-empty>
            @else
                <x-table>
                    <x-slot:head><th>Time</th><th>Artist</th><th>Client</th><th>Type</th><th>Status</th></x-slot:head>
                    @foreach($todays as $b)
                        <tr>
                            <td class="whitespace-nowrap font-medium">{{ $b->starts_at->format('H:i') }}–{{ $b->ends_at->format('H:i') }}</td>
                            <td>{{ $b->artist->name }}</td>
                            <td>{{ $b->client?->name ?? '—' }}</td>
                            <td>{{ $b->type->label() }}</td>
                            <td><x-badge :color="$b->status->color()">{{ $b->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-card title="Who's in today" :padding="false">
            @if($working->isEmpty())
                <x-empty>No artists yet. <a class="text-emerald-700 hover:underline" href="{{ route('crm.artists.index') }}" wire:navigate>Add the first one</a>.</x-empty>
            @else
                <x-table>
                    @foreach($working as $w)
                        <tr>
                            <td class="font-medium"><a class="hover:underline" href="{{ route('crm.artists.edit', $w['artist']) }}" wire:navigate>{{ $w['artist']->name }}</a></td>
                            <td class="text-right">
                                @forelse($w['windows'] as [$open, $close])
                                    <x-badge color="green">{{ $open->format('H:i') }}–{{ $close->format('H:i') }}</x-badge>
                                @empty
                                    <x-badge>Not in</x-badge>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</div>
