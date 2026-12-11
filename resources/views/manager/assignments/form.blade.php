@php
    $editing = (bool) $assignment;
    $value = fn ($key) => old($key, $editing ? ($key === 'start_date' || $key === 'end_date' ? $assignment->$key->toDateString() : $assignment->$key) : ($defaults[$key] ?? null));
    $conflict = session('conflict');
    $confirmable = session('overlap_confirmable', false);
@endphp
<x-app-layout :title="$editing ? 'Reschedule' : 'New Assignment'">
    <x-slot name="header">{{ $editing ? 'Reschedule assignment' : 'New Assignment' }}</x-slot>

    <div class="grid xl:grid-cols-5 gap-6 items-start">
        <x-card :title="$editing ? 'Reschedule' : 'Assign a technician to a site'" class="xl:col-span-3">
            @if ($editing)
                <div class="mb-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700 ring-1 ring-slate-200">
                    Current: <strong>{{ $assignment->technician->name }}</strong> at <strong>{{ $assignment->site->site_name }}</strong>, {{ $assignment->dateLabel() }}.
                    Saving keeps the current version as <em>superseded</em> (History) and creates a new one.
                </div>
                @if ($assignment->needs_review && ! $conflict)
                    <div class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-300" data-review-note>
                        This assignment needs review: approved leave overlaps it. Change the dates or give the job to another technician.
                    </div>
                @endif
            @endif

            @if ($errors->has('schedule'))
                <div class="mb-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-red-200" role="alert">
                    <p class="font-semibold">Not saved.</p>
                    <ul class="list-disc pl-5">@foreach ($errors->get('schedule') as $msg)<li>{{ $msg }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ $editing ? route('manager.assignments.update', $assignment) : route('manager.assignments.store') }}"
                  class="space-y-5"
                  x-data="{ start: @js($value('start_date')), end: @js($value('end_date')), confirmed: false }"
                  x-on:fill-dates.window="start = $event.detail.start; end = $event.detail.end">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="technician_employee_id" value="Technician" />
                        <select id="technician_employee_id" name="technician_employee_id" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Choose…</option>
                            @foreach ($technicians as $t)
                                <option value="{{ $t->id }}" @selected($value('technician_employee_id') == $t->id)>{{ $t->name }} ({{ $t->employee_code }})</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Only active technicians are listed.</p>
                        <x-input-error :messages="$errors->get('technician_employee_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="site_id" value="Site" />
                        <select id="site_id" name="site_id" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Choose…</option>
                            @foreach ($sites as $s)
                                <option value="{{ $s->id }}" @selected($value('site_id') == $s->id)>{{ $s->site_name }}{{ $s->isSunToThu() ? ' (Sun–Thu)' : '' }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('site_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="start_date" value="Start date" />
                        <input id="start_date" name="start_date" type="date" x-model="start" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="end_date" value="End date" />
                        <input id="end_date" name="end_date" type="date" x-model="end" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
                    </div>
                </div>
                <div>
                    <x-input-label for="notes" value="Notes (optional)" />
                    <textarea id="notes" name="notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ $value('notes') }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>

                @if ($confirmable)
                    <div class="rounded-lg bg-amber-50 p-4 ring-1 ring-amber-300 space-y-2" data-confirm-overlap>
                        <p class="font-semibold text-amber-900">Please confirm: one technician at two sites</p>
                        <p class="text-sm text-amber-900">This technician already has another assignment on some of these days. If this is on purpose, tick the box and press <strong>Save anyway</strong>. All managers will be notified.
                            Approved leave can never be overridden.</p>
                        <label class="flex items-start gap-2 text-sm font-medium text-amber-900">
                            <input type="checkbox" name="confirm_overlap" value="1" required x-model="confirmed" class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                            I confirm that this technician will work at two sites on the same days
                        </label>
                    </div>
                @endif

                <div class="flex gap-3">
                    @if ($confirmable)
                        <button class="inline-flex items-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 disabled:opacity-50" :disabled="!confirmed">Save anyway</button>
                    @else
                        <x-primary-button>{{ $editing ? 'Save new version' : 'Save' }}</x-primary-button>
                    @endif
                    <x-button-link :href="route('manager.assignments.index')" variant="secondary">Cancel</x-button-link>
                </div>
            </form>
        </x-card>

        <div class="xl:col-span-2 space-y-4">
            @if ($conflict)
                <x-conflict-panel :report="$conflict" />
            @else
                <x-card title="Rules checked when you save">
                    <ul class="list-disc pl-5 text-sm text-slate-600 space-y-1">
                        <li>Only active technicians can be assigned.</li>
                        <li>The end date cannot be before the start date.</li>
                        <li>Approved leave always blocks (pending and rejected leave do not).</li>
                        <li>One technician at two sites on the same days needs your confirmation.</li>
                        <li>Days off follow each site's working week.</li>
                    </ul>
                </x-card>
            @endif
        </div>
    </div>
</x-app-layout>
