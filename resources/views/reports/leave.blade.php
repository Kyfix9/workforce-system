<x-app-layout title="Leave report">
    <x-slot name="header">Reports</x-slot>
    @include('reports._tabs')

    <x-card title="Leave report" subtitle="Working days only (Monday to Friday). With a date filter, only the days inside the period are counted.">
        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end mb-4">
            <div><x-input-label for="from" value="From" /><x-text-input id="from" type="date" name="from" :value="$filters['from']" class="mt-1 block w-full text-sm" /></div>
            <div><x-input-label for="to" value="To" /><x-text-input id="to" type="date" name="to" :value="$filters['to']" class="mt-1 block w-full text-sm" /></div>
            <div>
                <x-input-label for="status" value="Status" />
                <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach (['pending', 'approved', 'rejected'] as $s)<option value="{{ $s }}" @selected($filters['status'] === $s)>{{ ucfirst($s) }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="employee" value="Employee" />
                <select id="employee" name="employee" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($employees as $e)<option value="{{ $e->id }}" @selected($filters['employee'] === $e->id)>{{ $e->name }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <x-primary-button>Show</x-primary-button>
                <x-button-link :href="request()->fullUrlWithQuery(['export' => 'csv'])" variant="secondary">CSV</x-button-link>
            </div>
        </form>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <x-stat label="Pending" :value="$summary['pending']" tone="amber" />
            <x-stat label="Approved" :value="$summary['approved']" tone="emerald" />
            <x-stat label="Rejected" :value="$summary['rejected']" tone="red" />
            <x-stat label="Approved working days" :value="$summary['approved_days']" />
        </div>

        <div class="overflow-x-auto -mx-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">Employee</th><th class="px-4 py-2">Type</th><th class="px-4 py-2">Dates</th><th class="px-4 py-2">Working days</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Reviewed by</th><th class="px-4 py-2">Remarks</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($rows as $l)
                        <tr>
                            <td class="px-4 py-2"><div class="font-medium">{{ $l->employee->name }}</div><div class="text-xs text-slate-500">{{ $l->employee->employee_code }}</div></td>
                            <td class="px-4 py-2">{{ $l->typeLabel() }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $l->dateLabel() }}</td>
                            <td class="px-4 py-2">{{ $l->workingDays($filters['from'], $filters['to']) }}</td>
                            <td class="px-4 py-2"><x-badge :status="$l->status" /></td>
                            <td class="px-4 py-2">{{ $l->reviewer?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ $l->remarks ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No leave matches these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-app-layout>
