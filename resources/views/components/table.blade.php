<div {{ $attributes->class(['overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        @isset($head)<thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>{{ $head }}</tr></thead>@endisset
        <tbody class="divide-y divide-slate-100 bg-white">{{ $slot }}</tbody>
    </table>
</div>
