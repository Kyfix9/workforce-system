<x-app-layout title="My Profile">
    <x-slot name="header">My Profile</x-slot>

    <div>
        <div class="max-w-3xl space-y-6">
            @if ($user->employee)
                <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl text-sm grid sm:grid-cols-4 gap-4">
                    <div><div class="text-xs text-slate-500">Employee code</div><div class="font-medium">{{ $user->employee->employee_code }}</div></div>
                    <div><div class="text-xs text-slate-500">Role</div><div class="font-medium">{{ $user->roleLabel() }}</div></div>
                    <div><div class="text-xs text-slate-500">Department</div><div class="font-medium">{{ $user->employee->department }}</div></div>
                    <div><div class="text-xs text-slate-500">Technician</div><div class="font-medium">{{ $user->employee->is_technician ? 'Yes' : 'No' }}</div></div>
                </div>
            @endif
            <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow-sm ring-1 ring-slate-200 rounded-xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
