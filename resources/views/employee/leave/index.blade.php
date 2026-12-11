<x-app-layout title="My Leave">
    <x-slot name="header">My Leave</x-slot>

    <x-card title="My leave requests" subtitle="Working days are counted Monday to Friday.">
        <x-slot name="actions"><x-button-link :href="route('employee.leave.create')">Request leave</x-button-link></x-slot>
        <div class="overflow-x-auto -m-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr><th class="px-4 py-2">Type</th><th class="px-4 py-2">Dates</th><th class="px-4 py-2">Working days</th><th class="px-4 py-2">Reason</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Manager remarks</th></tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($requests as $leave)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $leave->typeLabel() }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $leave->dateLabel() }}</td>
                            <td class="px-4 py-2">{{ $leave->workingDays() }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ $leave->reason ?: '—' }}</td>
                            <td class="px-4 py-2"><x-badge :status="$leave->status" /></td>
                            <td class="px-4 py-2 text-slate-600">
                                {{ $leave->remarks ?: '—' }}
                                @if ($leave->reviewer)<div class="text-xs text-slate-400">{{ $leave->reviewer->name }}, {{ $leave->reviewed_at?->format('d M Y H:i') }}</div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No leave requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    </x-card>
</x-app-layout>
