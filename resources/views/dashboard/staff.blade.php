<x-app-layout title="Dashboard">
    <x-slot name="header">{{ $readOnly ? 'Administrator dashboard' : 'Operations dashboard' }}</x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <x-stat label="Active technicians" :value="$stats['technicians']" />
        <x-stat label="At a site today" :value="$stats['active_today']" tone="indigo" />
        <x-stat label="Pending leave" :value="$stats['pending_leave']" tone="amber" :href="$readOnly ? null : route('manager.leave.index')" />
        <x-stat label="Needs review" :value="$stats['needs_review']" tone="red" :href="$readOnly ? null : route('manager.review.index')" />
        <x-stat label="Working locations" :value="$stats['sites']" :href="$readOnly ? route('admin.sites.index') : null" />
    </div>

    <x-roster :board="$board" :link-assignments="! $readOnly" title="All technicians">
        <x-slot name="actions">
            @unless ($readOnly)
                <x-button-link :href="route('manager.assignments.create')">+ New assignment</x-button-link>
            @endunless
        </x-slot>
        <x-slot name="above">
            <div class="px-4 py-2 text-sm bg-slate-50 border-b border-slate-200" data-on-leave-today>
                <span class="font-medium text-slate-700">On leave today:</span>
                @forelse ($onLeaveToday as $leave)
                    <span class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-xs ring-1 ring-slate-300 mr-1">{{ $leave->employee->name }} ({{ $leave->leave_type }})</span>
                @empty
                    <span class="text-slate-500">Nobody</span>
                @endforelse
            </div>
        </x-slot>
    </x-roster>
    @if ($readOnly)
        <p class="text-xs text-slate-500">This board is read-only for administrators. Leave decisions and scheduling are done by the Operations Manager.</p>
    @endif
</x-app-layout>
