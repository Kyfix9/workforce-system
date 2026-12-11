@php
    $editing = (bool) $employee;
    $v = fn ($key, $default = null) => old($key, $editing ? ($employee->$key ?? $employee->user->$key ?? $default) : $default);
@endphp
<x-app-layout :title="$editing ? 'Edit employee' : 'New employee'">
    <x-slot name="header">{{ $editing ? 'Edit employee' : 'New employee' }}</x-slot>

    <form method="POST" action="{{ $editing ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="grid lg:grid-cols-2 gap-6 items-start max-w-5xl">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card title="Login account" subtitle="Used to sign in. The role decides which pages the person can open.">
            <div class="space-y-4">
                <div><x-input-label for="name" value="Full name" /><x-text-input id="name" name="name" class="mt-1 block w-full" :value="$v('name')" required maxlength="100" /><x-input-error :messages="$errors->get('name')" class="mt-1" /></div>
                <div><x-input-label for="email" value="E-mail" /><x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="$v('email')" required /><x-input-error :messages="$errors->get('email')" class="mt-1" /></div>
                <div>
                    <x-input-label for="role" value="Role" />
                    <select id="role" name="role" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($roles as $k => $label)<option value="{{ $k }}" @selected($v('role', 'employee') === $k)>{{ $label }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><x-input-label for="password" :value="$editing ? 'New password (optional)' : 'Password'" /><x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="! $editing" /><x-input-error :messages="$errors->get('password')" class="mt-1" /></div>
                    <div><x-input-label for="password_confirmation" value="Confirm password" /><x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" /></div>
                </div>
                <p class="text-xs text-slate-500">At least 8 characters.</p>
            </div>
        </x-card>

        <x-card title="Employee profile" subtitle="Only active technicians can be assigned to sites.">
            <div class="space-y-4">
                <div><x-input-label for="employee_code" value="Employee code" /><x-text-input id="employee_code" name="employee_code" class="mt-1 block w-full font-mono" :value="$v('employee_code', $nextCode)" required /><x-input-error :messages="$errors->get('employee_code')" class="mt-1" /></div>
                <div><x-input-label for="department" value="Department" /><x-text-input id="department" name="department" class="mt-1 block w-full" :value="$v('department', 'Field Service')" required /><x-input-error :messages="$errors->get('department')" class="mt-1" /></div>
                <div><x-input-label for="phone" value="Phone (optional)" /><x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="$v('phone')" /><x-input-error :messages="$errors->get('phone')" class="mt-1" /></div>
                <div>
                    <x-input-label for="employment_status" value="Employment status" />
                    <select id="employment_status" name="employment_status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="active" @selected($v('employment_status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected($v('employment_status') === 'inactive')>Inactive</option>
                    </select>
                    <x-input-error :messages="$errors->get('employment_status')" class="mt-1" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_technician" value="0">
                    <input type="checkbox" name="is_technician" value="1" @checked($v('is_technician', true)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    This employee is a technician (can be sent to sites)
                </label>
            </div>
        </x-card>

        <div class="lg:col-span-2 flex gap-3">
            <x-primary-button>{{ $editing ? 'Save changes' : 'Create account and profile' }}</x-primary-button>
            <x-button-link :href="route('admin.employees.index')" variant="secondary">Cancel</x-button-link>
        </div>
    </form>
</x-app-layout>
