<x-app-layout title="Leave Requests">
    <x-slot name="header">Leave Requests</x-slot>

    <x-card title="Waiting for a decision" :subtitle="$pending->count().' pending · working days counted Monday to Friday'">
        <div class="space-y-4">
            @forelse ($pending as $leave)
                <article class="rounded-lg ring-1 ring-slate-200 p-4" x-data="{ remarks: '' }" data-leave="{{ $leave->id }}">
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="flex-1 min-w-[14rem]">
                            <div class="font-semibold text-slate-900">{{ $leave->employee->name }} <span class="text-xs font-normal text-slate-500">{{ $leave->employee->employee_code }}</span></div>
                            <div class="text-sm text-slate-700">{{ $leave->typeLabel() }} · {{ $leave->dateLabel() }} · <strong>{{ $leave->workingDays() }}</strong> working day(s)</div>
                            @if ($leave->reason)<div class="text-sm text-slate-500 mt-1">“{{ $leave->reason }}”</div>@endif
                            <div class="text-xs text-slate-400 mt-1">Requested {{ $leave->created_at->diffForHumans() }}</div>
                            @if ($affected[$leave->id]->isNotEmpty())
                                <div class="mt-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200">
                                    If approved, {{ $affected[$leave->id]->count() }} assignment(s) will be marked <strong>Needs review</strong>:
                                    {{ $affected[$leave->id]->map(fn ($a) => $a->site->site_name.' ('.$a->dateLabel().')')->implode('; ') }}
                                </div>
                            @endif
                        </div>
                        <div class="w-full sm:w-80 space-y-2">
                            <label class="sr-only" for="remarks-{{ $leave->id }}">Remarks</label>
                            <textarea id="remarks-{{ $leave->id }}" x-model="remarks" rows="2" placeholder="Remarks (required when rejecting)"
                                      class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('manager.leave.approve', $leave) }}" class="flex-1">@csrf
                                    <input type="hidden" name="remarks" :value="remarks">
                                    <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('manager.leave.reject', $leave) }}" class="flex-1">@csrf
                                    <input type="hidden" name="remarks" :value="remarks">
                                    <button class="w-full rounded-lg bg-white px-3 py-2 text-sm font-medium text-red-700 ring-1 ring-red-300 hover:bg-red-50">Reject</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">No pending leave requests. 🎉</p>
            @endforelse
            <x-input-error :messages="$errors->get('remarks')" />
        </div>
    </x-card>

    <x-card title="Recently decided">
        <div class="overflow-x-auto -m-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">Employee</th><th class="px-4 py-2">Leave</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Remarks</th><th class="px-4 py-2">Reviewed</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($decided as $leave)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $leave->employee->name }}</td>
                            <td class="px-4 py-2">{{ $leave->typeLabel() }}<div class="text-xs text-slate-500">{{ $leave->dateLabel() }}</div></td>
                            <td class="px-4 py-2"><x-badge :status="$leave->status" /></td>
                            <td class="px-4 py-2 text-slate-600">{{ $leave->remarks ?: '—' }}</td>
                            <td class="px-4 py-2 text-xs text-slate-500">{{ $leave->reviewer?->name }}<br>{{ $leave->reviewed_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-4 text-slate-500">Nothing decided yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-app-layout>
