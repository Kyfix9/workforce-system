<x-app-layout title="Dashboard">
    <x-slot name="header">Dashboard</x-slot>

    <div class="flex flex-wrap items-center gap-4">
        <div class="mr-auto">
            <p class="text-2xl font-bold text-slate-900">Hello, {{ $employee->name }}</p>
            <p class="text-sm text-slate-500">{{ $employee->employee_code }} · {{ $employee->department }} · {{ now()->format('l, d F Y') }}</p>
        </div>
        <x-button-link :href="route('employee.leave.create')">Request leave</x-button-link>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat label="Pending leave" :value="$counts['pending'] ?? 0" tone="amber" :href="route('employee.leave.index')" />
        <x-stat label="Approved leave" :value="$counts['approved'] ?? 0" tone="emerald" :href="route('employee.leave.index')" />
        <x-stat label="Rejected leave" :value="$counts['rejected'] ?? 0" tone="red" :href="route('employee.leave.index')" />
        <x-stat label="Upcoming assignments" :value="$upcomingCount" tone="indigo" :href="route('employee.schedule')" />
    </div>

    <x-roster :board="$board" title="My schedule" />

    <div class="grid lg:grid-cols-2 gap-6">
        <x-card title="Recent leave requests">
            <x-slot name="actions"><a href="{{ route('employee.leave.index') }}" class="text-sm text-indigo-600 hover:underline">See all</a></x-slot>
            <ul class="divide-y -my-2">
                @forelse ($recentLeave as $leave)
                    <li class="py-2 flex items-center gap-3">
                        <div class="flex-1">
                            <div class="text-sm font-medium">{{ $leave->typeLabel() }}</div>
                            <div class="text-xs text-slate-500">{{ $leave->dateLabel() }} · {{ $leave->workingDays() }} working day(s)</div>
                        </div>
                        <x-badge :status="$leave->status" />
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">You have not requested leave yet.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="Upcoming schedule">
            <x-slot name="actions"><a href="{{ route('employee.schedule') }}" class="text-sm text-indigo-600 hover:underline">My schedule</a></x-slot>
            <ul class="divide-y -my-2">
                @forelse ($upcoming as $a)
                    <li class="py-2">
                        <div class="text-sm font-medium flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $a->site->colour() }}"></span>{{ $a->site->site_name }}
                        </div>
                        <div class="text-xs text-slate-500">{{ $a->dateLabel() }} · {{ $a->site->workWeekLabel() }}</div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No upcoming assignments.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
