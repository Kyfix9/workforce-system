@props(['report'])
@php $fmt = fn ($d) => \Carbon\Carbon::parse($d)->format('d M'); @endphp
<div class="rounded-xl ring-1 ring-red-200 bg-red-50/50 p-4 space-y-4" data-conflict-panel>
    <div>
        <h3 class="font-semibold text-red-800">Where the proposed dates clash</h3>
        <p class="text-xs text-slate-600">{{ \Carbon\Carbon::parse($report['start'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($report['end'])->format('d M Y') }}</p>
    </div>

    {{-- Timeline bar: red = clash, green = free --}}
    <div class="flex h-8 w-full overflow-hidden rounded-md ring-1 ring-slate-300" aria-label="Timeline of the proposed dates">
        @foreach ($report['runs'] as $run)
            <div @class(['flex items-center justify-center text-[11px] font-medium px-1 truncate border-r border-white last:border-r-0',
                         'bg-red-500 text-white' => $run['clash'], 'bg-emerald-500 text-white' => ! $run['clash']])
                 style="flex: {{ $run['days'] }} 1 0%" title="{{ $fmt($run['start']) }} – {{ $fmt($run['end']) }}"
                 data-run="{{ $run['clash'] ? 'clash' : 'free' }}">
                {{ $run['clash'] ? 'Clash' : $run['days'].' d free' }}
            </div>
        @endforeach
    </div>

    <ul class="space-y-1 text-sm">
        @foreach ($report['clashes'] as $c)
            <li class="flex items-start gap-2" data-clash="{{ $c['type'] }}">
                <span class="mt-1.5 h-2 w-2 rounded-full shrink-0 {{ $c['type'] === 'leave' ? 'bg-slate-500' : 'bg-red-500' }}"></span>
                <span><strong>{{ $c['label'] }}</strong> clashes on {{ $fmt($c['start']) }}{{ $c['start'] !== $c['end'] ? ' – '.$fmt($c['end']) : '' }}</span>
            </li>
        @endforeach
    </ul>

    <div>
        <p class="text-sm font-medium text-slate-700">Days that are free for this technician</p>
        @if (count($report['free']))
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($report['free'] as $f)
                    <button type="button" class="rounded-full bg-white px-3 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-300 hover:bg-emerald-50"
                            @click="$dispatch('fill-dates', { start: '{{ $f['start'] }}', end: '{{ $f['end'] }}' })" data-free="{{ $f['start'] }}|{{ $f['end'] }}">
                        {{ $fmt($f['start']) }}{{ $f['start'] !== $f['end'] ? ' – '.$fmt($f['end']) : '' }} ({{ $f['days'] }} d)
                    </button>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-slate-500">These buttons only fill in the dates. Press Save to run the checks again.</p>
        @else
            <p class="text-xs text-slate-500">No free days inside this range.</p>
        @endif
    </div>
</div>
