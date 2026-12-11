<x-app-layout title="Schedule">
    <x-slot name="header">Schedule</x-slot>

    <x-card>
        <div class="flex flex-wrap items-center gap-3 -mt-1 mb-4">
            <nav class="flex gap-1 rounded-lg bg-slate-100 p-1 text-sm mr-auto" aria-label="Tabs">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('manager.assignments.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
                       @class(['rounded-md px-3 py-1.5 font-medium', 'bg-white shadow text-slate-900' => $tab === $key, 'text-slate-600 hover:text-slate-900' => $tab !== $key])
                       @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <x-button-link :href="route('manager.assignments.create')">+ New assignment</x-button-link>
        </div>

        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4 items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <x-input-label for="technician" value="Technician" />
                <select id="technician" name="technician" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($technicians as $t)<option value="{{ $t->id }}" @selected(request('technician') == $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="site" value="Site" />
                <select id="site" name="site" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($sites as $s)<option value="{{ $s->id }}" @selected(request('site') == $s->id)>{{ $s->site_name }}</option>@endforeach
                </select>
            </div>
            <div><x-input-label for="from" value="From" /><x-text-input id="from" type="date" name="from" :value="request('from')" class="mt-1 block w-full text-sm" /></div>
            <div><x-input-label for="to" value="To" /><x-text-input id="to" type="date" name="to" :value="request('to')" class="mt-1 block w-full text-sm" /></div>
            <div class="flex gap-2">
                <x-primary-button class="justify-center">Filter</x-primary-button>
                <x-button-link :href="route('manager.assignments.index', ['tab' => $tab])" variant="secondary">Clear</x-button-link>
            </div>
        </form>

        <div class="overflow-x-auto -mx-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr><th class="px-4 py-2">Technician</th><th class="px-4 py-2">Site</th><th class="px-4 py-2">Dates</th><th class="px-4 py-2">Working days</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Notes</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($assignments as $a)
                        <tr data-assignment="{{ $a->id }}">
                            <td class="px-4 py-2"><div class="font-medium">{{ $a->technician->name }}</div><div class="text-xs text-slate-500">{{ $a->technician->employee_code }}</div></td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $a->site->colour() }}"></span>{{ $a->site->site_name }}</div>
                                @if ($a->site->isSunToThu())<div class="text-xs text-slate-500">Sunday to Thursday</div>@endif
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $a->dateLabel() }}</td>
                            <td class="px-4 py-2">{{ $a->workingDays() }}</td>
                            <td class="px-4 py-2 space-x-1">
                                <x-badge :status="$a->status" />
                                @if ($a->needs_review && $a->isActive())<x-badge status="review" />@endif
                            </td>
                            <td class="px-4 py-2 text-slate-600 max-w-xs">{{ $a->notes ?: '—' }}</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                @if ($a->isActive())
                                    <a href="{{ route('manager.assignments.edit', $a) }}" class="text-indigo-600 hover:underline font-medium">Reschedule</a>
                                @else
                                    <span class="text-xs text-slate-400">Replaced {{ $a->updated_at->format('d M Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No assignments match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $assignments->links() }}</div>
    </x-card>
</x-app-layout>
