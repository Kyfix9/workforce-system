<x-app-layout title="Request Leave">
    <x-slot name="header">Request Leave</x-slot>

    <x-card title="New leave request" class="max-w-2xl">
        <form method="POST" action="{{ route('employee.leave.store') }}" class="space-y-5">
            @csrf
            <div>
                <x-input-label for="leave_type" value="Leave type" />
                <select id="leave_type" name="leave_type" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('leave_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('leave_type')" class="mt-1" />
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="start_date" value="First day" />
                    <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date')" required />
                    <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="end_date" value="Last day" />
                    <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date')" required />
                    <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
                </div>
            </div>
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 ring-1 ring-slate-200">
                Days off (Saturday and Sunday) do not need to be requested. Only working days are counted.
                You can include a weekend inside a longer leave; it will not be counted.
            </p>
            <div>
                <x-input-label for="reason" value="Reason (optional)" />
                <textarea id="reason" name="reason" rows="3" maxlength="1000" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" class="mt-1" />
            </div>
            <div class="flex gap-3">
                <x-primary-button>Send request</x-primary-button>
                <x-button-link :href="route('employee.leave.index')" variant="secondary">Cancel</x-button-link>
            </div>
        </form>
    </x-card>
</x-app-layout>
