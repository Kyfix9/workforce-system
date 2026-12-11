<x-app-layout title="Employees & Accounts">
    <x-slot name="header">Employees &amp; Accounts</x-slot>

    <x-card>
        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-4 items-end">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" :value="request('q')" placeholder="Name, e-mail, code, department" class="mt-1 block w-full text-sm" />
            </div>
            <div>
                <x-input-label for="role" value="Role" />
                <select id="role" name="role" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach ($roles as $k => $label)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="technician" value="Technician" />
                <select id="technician" name="technician" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option><option value="1" @selected(request('technician') === '1')>Technicians</option><option value="0" @selected(request('technician') === '0')>Not technicians</option>
                </select>
            </div>
            <div>
                <x-input-label for="status" value="Status" />
                <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2"><x-primary-button>Filter</x-primary-button><x-button-link :href="route('admin.employees.index')" variant="secondary">Clear</x-button-link></div>
        </form>

        <div class="flex justify-between items-center mb-3">
            <p class="text-sm text-slate-500">{{ $employees->total() }} employee(s)</p>
            <x-button-link :href="route('admin.employees.create')">+ New employee</x-button-link>
        </div>

        <div class="overflow-x-auto -mx-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">Code</th><th class="px-4 py-2">Name</th><th class="px-4 py-2">Role</th><th class="px-4 py-2">Department</th><th class="px-4 py-2">Technician</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($employees as $e)
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs">{{ $e->employee_code }}</td>
                            <td class="px-4 py-2"><div class="font-medium">{{ $e->user->name }}</div><div class="text-xs text-slate-500">{{ $e->user->email }}</div></td>
                            <td class="px-4 py-2">{{ $e->user->roleLabel() }}</td>
                            <td class="px-4 py-2">{{ $e->department }}</td>
                            <td class="px-4 py-2">{{ $e->is_technician ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-2"><x-badge :status="$e->employment_status" /></td>
                            <td class="px-4 py-2 text-right"><a href="{{ route('admin.employees.edit', $e) }}" class="text-indigo-600 hover:underline font-medium">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No employees match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $employees->links() }}</div>
    </x-card>
</x-app-layout>
