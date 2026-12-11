<x-app-layout title="Needs Review">
    <x-slot name="header">Needs Review</x-slot>

    <x-card title="Assignments that overlap approved leave" subtitle="Nothing was deleted. Reschedule each one (or move it to another technician); the old version is kept in History.">
        <div class="space-y-3">
            @forelse ($assignments as $a)
                <div class="flex flex-wrap items-center gap-3 rounded-lg p-3 ring-2 ring-amber-300 bg-amber-50/40" data-assignment="{{ $a->id }}">
                    <div class="flex-1 min-w-[14rem]">
                        <div class="font-semibold">{{ $a->technician->name }} <span class="text-xs font-normal text-slate-500">{{ $a->technician->employee_code }}</span></div>
                        <div class="text-sm">{{ $a->site->site_name }} · {{ $a->dateLabel() }}</div>
                    </div>
                    <x-button-link :href="route('manager.assignments.edit', $a)">Reschedule</x-button-link>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">Nothing needs review right now.</p>
            @endforelse
        </div>
    </x-card>
</x-app-layout>
