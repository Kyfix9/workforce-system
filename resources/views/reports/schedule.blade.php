<x-app-layout title="Schedule report">
    <x-slot name="header">Reports</x-slot>
    @include('reports._tabs')

    <x-card title="Schedule report" subtitle="Working days follow each site's working week. With a date filter, only the days inside the period are counted.">
        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end mb-4">
            <div><x-input-label for="from" value="From" /><x-text-input id="from" type="date" name="from" :value="$filters['from']" class="mt-1 block w-full text-sm" /></div>
            <div><x-input-label for="to" value="To" /><x-text-input id="to" type="date" name="to" :value="$filters['to']" class="mt-1 block w-full text-sm" /></div>
            <div>
                <x-input-label for="status" value="Status" />
                <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    @foreach (['scheduled' => 'Active', 'superseded' => 'Superseded', 'all' => 'All'] as $k => $label)<option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="technician" value="Technician" />
                <select id="technician" name="technician" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($technicians as $t)<option value="{{ $t->id }}" @selected($filters['technician'] === $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="site" value="Site" />
                <select id="site" name="site" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($sites as $s)<option value="{{ $s->id }}" @selected($filters['site'] === $s->id)>{{ $s->site_name }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <x-primary-button>Show</x-primary-button>
                <x-button-link :href="request()->fullUrlWithQuery(['export' => 'csv'])" variant="secondary">CSV</x-button-link>
            </div>
        </form>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-stat label="Assignments" :value="$summary['assignments']" />
            <x-stat label="Total working days" :value="$summary['working_days']" tone="indigo" />
            <x-stat label="Technicians" :value="$summary['technicians']" />
            <x-stat label="Needing review" :value="$summary['needs_review']" tone="red" />
        </div>

        <div class="overflow-x-auto -mx-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">Technician</th><th class="px-4 py-2">Site</th><th class="px-4 py-2">Working week</th><th class="px-4 py-2">Dates</th><th class="px-4 py-2">Working days</th><th class="px-4 py-2">Status</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($rows as $a)
                        <tr>
                            <td class="px-4 py-2"><div class="font-medium">{{ $a->technician->name }}</div><div class="text-xs text-slate-500">{{ $a->technician->employee_code }}</div></td>
                            <td class="px-4 py-2">{{ $a->site->site_name }}</td>
                            <td class="px-4 py-2">{{ $a->site->workWeekLabel() }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $a->dateLabel() }}</td>
                            <td class="px-4 py-2">{{ $a->workingDays($filters['from'], $filters['to']) }}</td>
                            <td class="px-4 py-2 space-x-1"><x-badge :status="$a->status" />@if ($a->needs_review)<x-badge status="review" />@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No assignments match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-app-layout>
