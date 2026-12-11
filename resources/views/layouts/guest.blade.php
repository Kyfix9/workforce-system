<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('app.name', 'Workforce Scheduler') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-white">
<div class="min-h-full grid lg:grid-cols-2">
    {{-- Left: decorative panel with a mini schedule --}}
    <aside class="hidden lg:flex flex-col justify-between bg-slate-900 p-12 text-slate-300" aria-hidden="true">
        <div class="flex items-center gap-3">
            <span class="grid place-items-center h-10 w-10 rounded-lg bg-indigo-500 text-white font-bold">WS</span>
            <span class="text-white font-semibold">Workforce Scheduler</span>
        </div>
        <div>
            <p class="text-3xl font-bold leading-tight text-white">Every technician,<br>every site,<br>every day.</p>
            <p class="mt-3 max-w-md text-sm text-slate-400">Site schedules and leave requests in one place. Approved leave is checked automatically whenever someone is scheduled.</p>

            <div class="mt-10 rounded-xl bg-slate-800/60 p-4 ring-1 ring-slate-700 max-w-lg">
                <div class="grid grid-cols-[6rem_repeat(5,1fr)] gap-1 text-[10px] text-slate-500 mb-2">
                    <span></span>@foreach (['Mon','Tue','Wed','Thu','Fri'] as $d)<span class="text-center">{{ $d }}</span>@endforeach
                </div>
                @php
                    $names = $loginSites ?? [];
                    $rows = [
                        ['Ahmad F.', [[0, 3, 0], [3, 2, 1]]],
                        ['Bala K.', [[0, 2, 2], [2, 3, 'leave']]],
                        ['Chong W.L.', [[1, 4, 3]]],
                        ['Danial H.', [[0, 5, 4]]],
                    ];
                    $colours = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899'];
                @endphp
                @foreach ($rows as [$who, $bars])
                    <div class="grid grid-cols-[6rem_repeat(5,1fr)] gap-1 mb-1 items-center">
                        <span class="text-xs text-slate-400 truncate">{{ $who }}</span>
                        @foreach ($bars as [$col, $span, $site])
                            @if ($site === 'leave')
                                <span class="min-h-[1.75rem] rounded roster-leave text-[10px] leading-tight text-slate-700 px-1.5 py-1 flex items-center" style="grid-column: {{ $col + 2 }} / span {{ $span }}">On leave</span>
                            @else
                                <span class="min-h-[1.75rem] rounded text-[10px] leading-tight text-white px-1.5 py-1 flex items-center line-clamp-2" style="grid-column: {{ $col + 2 }} / span {{ $span }}; background: {{ $colours[$site] }}">{{ $names[$site] ?? 'Site '.($site + 1) }}</span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        <p class="text-xs text-slate-500">IMS568 Final Year Project · prototype with synthetic data</p>
    </aside>

    {{-- Right: the form --}}
    <main class="flex items-center justify-center p-6 sm:p-12 bg-slate-50 lg:bg-white">
        <div class="w-full max-w-sm">
            <div class="lg:hidden mb-8 flex items-center gap-3">
                <span class="grid place-items-center h-10 w-10 rounded-lg bg-indigo-600 text-white font-bold">WS</span>
                <span class="font-semibold">Workforce Scheduler</span>
            </div>
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
