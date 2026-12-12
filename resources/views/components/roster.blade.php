@props(['board', 'linkAssignments' => false, 'title' => 'Schedule board', 'nameWidth' => '13rem'])
@php
    $count = $board['count'];
    $minCol = match (true) { $count <= 7 => 96, $count <= 14 => 54, default => 34 };
    $cols = "{$nameWidth} repeat({$count}, minmax({$minCol}px, 1fr))";
    $todayStart = now()->startOfWeek()->toDateString();
@endphp
<section {{ $attributes->merge(['class' => 'rounded-xl bg-white shadow-sm ring-1 ring-slate-200']) }}
         x-data="{ tip: null, x: 0, y: 0,
                   show(e) { const r = e.currentTarget.getBoundingClientRect(); this.tip = JSON.parse(e.currentTarget.dataset.tip);
                             this.x = Math.min(Math.max(r.left + r.width / 2, 150), window.innerWidth - 150); this.y = r.bottom + 8; },
                   hide() { this.tip = null } }"
         @scroll.window="hide()" data-roster>
    {{-- Controls --}}
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3">
        <div class="mr-auto">
            <h2 class="font-semibold text-slate-900">{{ $title }}</h2>
            <p class="text-xs text-slate-500">
                {{ \Carbon\Carbon::parse($board['start'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($board['end'])->format('d M Y') }}
            </p>
        </div>
        {{ $actions ?? '' }}
        <nav class="inline-flex rounded-lg ring-1 ring-slate-300 overflow-hidden text-sm" aria-label="Move the board">
            <a href="{{ request()->fullUrlWithQuery(['start' => $board['prev']]) }}" class="px-3 py-1.5 hover:bg-slate-50">&larr; Earlier</a>
            <a href="{{ request()->fullUrlWithQuery(['start' => $todayStart]) }}" class="px-3 py-1.5 border-x border-slate-300 hover:bg-slate-50 font-medium">Today</a>
            <a href="{{ request()->fullUrlWithQuery(['start' => $board['next']]) }}" class="px-3 py-1.5 hover:bg-slate-50">Later &rarr;</a>
        </nav>
        <nav class="inline-flex rounded-lg ring-1 ring-slate-300 overflow-hidden text-sm" aria-label="Weeks shown">
            @foreach (\App\Services\RosterBuilder::WEEK_OPTIONS as $w)
                <a href="{{ request()->fullUrlWithQuery(['weeks' => $w, 'start' => $board['start']]) }}"
                   @class(['px-3 py-1.5', 'bg-slate-900 text-white' => $board['weeks'] === $w, 'hover:bg-slate-50' => $board['weeks'] !== $w, 'border-l border-slate-300' => ! $loop->first])
                   @if($board['weeks'] === $w) aria-current="true" @endif>{{ $w }} {{ \Illuminate\Support\Str::plural('week', $w) }}</a>
            @endforeach
        </nav>
    </div>

    {{ $above ?? '' }}

    {{-- Grid --}}
    <div class="overflow-x-auto" @scroll="hide()">
        <div class="min-w-max" style="min-width: 100%">
            {{-- Day header --}}
            <div class="grid border-b border-slate-200 bg-slate-50 text-[11px] text-slate-500 sticky top-0" style="grid-template-columns: {{ $cols }}">
                <div class="px-3 py-2 font-semibold uppercase tracking-wide">Technician</div>
                @foreach ($board['days'] as $d)
                    <div @class(['py-1.5 text-center border-l border-slate-200 leading-tight',
                                 'bg-indigo-600 text-white font-semibold' => $d['is_today']])
                         @if($d['is_today']) aria-label="Today" @endif>
                        <div>{{ $count > 14 ? mb_substr($d['dow'], 0, 1) : $d['dow'] }}</div>
                        <div class="text-xs font-semibold {{ $d['is_today'] ? '' : 'text-slate-700' }}">{{ $d['day'] }}</div>
                        @if ($loop->first || $d['day'] === '1')<div class="text-[10px]">{{ $d['month'] }}</div>@endif
                    </div>
                @endforeach
            </div>

            {{-- Rows --}}
            @forelse ($board['rows'] as $row)
                <div class="grid border-b border-slate-100 last:border-b-0"
                     style="grid-template-columns: {{ $cols }}; grid-template-rows: repeat({{ $row['lanes'] }}, minmax(2.75rem, auto));"
                     data-row="{{ $row['employee_id'] }}">
                    <div class="px-3 py-2 border-r border-slate-200 flex flex-col justify-center min-w-0" style="grid-column: 1; grid-row: 1 / span {{ $row['lanes'] }};">
                        <div class="text-sm font-medium text-slate-900 truncate">{{ $row['name'] }}</div>
                        <div class="flex items-center gap-1.5 mt-0.5 min-w-0">
                            <span class="text-[11px] text-slate-400 shrink-0">{{ $row['code'] }}</span>
                            <span @class(['text-[10px] rounded-full px-1.5 py-0.5 truncate',
                                          'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $row['chip_type'] === 'site',
                                          'bg-slate-100 text-slate-600 ring-1 ring-slate-200' => $row['chip_type'] === 'leave',
                                          'bg-white text-slate-400 ring-1 ring-slate-200' => $row['chip_type'] === 'none'])
                                  title="{{ $row['chip'] }}">{{ $row['chip'] }}</span>
                        </div>
                    </div>

                    {{-- Day cells: days off are grey, today is tinted --}}
                    @foreach ($board['days'] as $d)
                        @php $sundayWork = in_array($d['index'], $row['sunday_work'], true); @endphp
                        <div @class(['border-l border-slate-100',
                                     'bg-slate-100' => $row['off'][$d['index']] && ! $d['is_today'] && ! $sundayWork,
                                     'bg-amber-100 border-t-2 border-t-amber-400' => $sundayWork,
                                     'bg-indigo-50' => $d['is_today'] && ! $sundayWork])
                             style="grid-column: {{ $d['index'] + 2 }}; grid-row: 1 / span {{ $row['lanes'] }};"
                             @if($row['off'][$d['index']]) data-day-off @endif
                             @if($sundayWork) data-sunday-work title="Works on Sunday" @endif></div>
                    @endforeach

                    @if ($row['empty'])
                        <div class="self-center px-3 text-xs italic text-slate-400" style="grid-column: 2 / -1; grid-row: 1;">Free this period</div>
                    @endif

                    @foreach ($row['segments'] as $seg)
                        @php
                            $style = "grid-column: ".($seg['col'] + 2)." / span {$seg['span']}; grid-row: ".($seg['lane'] + 1).";";
                            if ($seg['type'] === 'assign') {
                                $style .= "background-color: {$seg['colour']};";
                            }
                            $href = $linkAssignments && $seg['assignment_id'] ? route('manager.assignments.edit', $seg['assignment_id']) : null;
                            $tag = $href ? 'a' : 'div';
                        @endphp
                        <{{ $tag }} @if($href) href="{{ $href }}" @else tabindex="0" @endif
                            @class(['relative z-10 m-1 min-w-0 rounded-md py-1 flex items-center gap-1 text-[11px] leading-tight outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'text-white shadow-sm' => $seg['type'] === 'assign',
                                    'roster-leave text-slate-700 ring-1 ring-slate-300' => $seg['type'] === 'leave',
                                    'bg-white text-slate-600 border border-dashed border-slate-400' => $seg['type'] === 'pending',
                                    'roster-review' => $seg['review'],
                                    'px-1.5' => ! $seg['compact'], 'px-0.5 justify-center' => $seg['compact']])
                            style="{{ $style }}"
                            data-segment="{{ $seg['type'] }}" data-span="{{ $seg['span'] }}"
                            data-tip="{{ json_encode($seg['tip']) }}"
                            @mouseenter="show($event)" @mouseleave="hide()" @focus="show($event)" @blur="hide()"
                            aria-label="{{ $seg['tip']['title'] }}, {{ $seg['tip']['dates'] }}">
                            <span class="min-w-0 flex-1 font-medium {{ $seg['compact'] ? 'truncate text-center' : 'line-clamp-2 break-words' }}">{{ $seg['compact'] ? $seg['short_label'] : $seg['label'] }}</span>
                            @foreach ($seg['sunday_offsets'] as $o)
                                {{-- Amber strip under the Sunday inside the box --}}
                                <span class="pointer-events-none absolute bottom-0 h-1.5 rounded-b-sm bg-amber-400" data-sunday-mark
                                      style="left: {{ $o / $seg['span'] * 100 }}%; width: {{ 100 / $seg['span'] }}%;"></span>
                            @endforeach
                            @if ($seg['show_sun_thu_tag'])
                                <span class="shrink-0 rounded bg-white/25 px-1 text-[9px] font-semibold uppercase tracking-wide" data-sun-thu>Sun–Thu</span>
                            @endif
                        </{{ $tag }}>
                    @endforeach
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-500">No technicians to show.</p>
            @endforelse
        </div>
    </div>

    {{-- Legend --}}
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-600" aria-label="Legend">
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded bg-indigo-600"></span> At a site (colour per site)</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded roster-leave ring-1 ring-slate-300"></span> On leave (approved)</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded border border-dashed border-slate-400 bg-white"></span> Leave requested</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded bg-slate-100 ring-1 ring-slate-200"></span> Day off</span>
        <span class="inline-flex items-center gap-1.5"><span class="rounded bg-slate-500 px-1 text-[9px] font-semibold text-white">SUN–THU</span> Site works Sunday to Thursday</span>
        <span class="inline-flex items-center gap-1.5"><span class="relative h-3 w-5 rounded bg-amber-100 ring-1 ring-amber-300"><span class="absolute inset-x-0 bottom-0 h-1 bg-amber-400"></span></span> Working on Sunday</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded bg-indigo-600 roster-review"></span> Needs review</span>
    </div>

    {{-- Tooltip --}}
    <div x-show="tip" x-cloak role="tooltip"
         class="fixed z-50 w-72 -translate-x-1/2 rounded-lg bg-slate-900 px-3 py-2.5 text-xs text-slate-200 shadow-xl pointer-events-none"
         :style="`left:${x}px; top:${y}px`">
        <template x-if="tip">
            <div class="space-y-0.5">
                <div class="text-sm font-semibold text-white" x-text="tip.title"></div>
                <div x-text="tip.kind" class="text-indigo-300"></div>
                <div x-text="tip.dates"></div>
                <div x-text="tip.place"></div>
                <div x-text="tip.week" class="text-slate-400"></div>
            </div>
        </template>
    </div>
</section>
