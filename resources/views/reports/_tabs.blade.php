<nav class="flex gap-1 rounded-lg bg-slate-200/70 p-1 text-sm w-fit" aria-label="Reports">
    @foreach (['reports.leave' => 'Leave report', 'reports.schedule' => 'Schedule report'] as $r => $label)
        <a href="{{ route($r) }}" @class(['rounded-md px-3 py-1.5 font-medium', 'bg-white shadow text-slate-900' => request()->routeIs($r), 'text-slate-600 hover:text-slate-900' => ! request()->routeIs($r)])>{{ $label }}</a>
    @endforeach
</nav>
