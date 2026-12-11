<x-app-layout title="Working Locations">
    <x-slot name="header">Working Locations</x-slot>

    <x-card>
        <form method="GET" class="flex flex-wrap gap-3 mb-4 items-end">
            <div class="flex-1 min-w-[14rem]"><x-input-label for="q" value="Search" /><x-text-input id="q" name="q" :value="request('q')" placeholder="Site name or address" class="mt-1 block w-full text-sm" /></div>
            <div>
                <x-input-label for="week" value="Working week" />
                <select id="week" name="week" class="mt-1 block w-full rounded-md border-slate-300 text-sm">
                    <option value="">All</option>
                    @foreach (\App\Support\WorkWeek::OPTIONS as $k => $label)<option value="{{ $k }}" @selected(request('week') === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2"><x-primary-button>Filter</x-primary-button><x-button-link :href="route('admin.sites.index')" variant="secondary">Clear</x-button-link></div>
            <x-button-link :href="route('admin.sites.create')" class="ml-auto">+ New site</x-button-link>
        </form>

        <div class="overflow-x-auto -mx-4">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-2">Site</th><th class="px-4 py-2">Contact</th><th class="px-4 py-2">Working week</th><th class="px-4 py-2">Active assignments</th><th class="px-4 py-2"></th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($sites as $site)
                        <tr>
                            <td class="px-4 py-2">
                                <div class="font-medium flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $site->colour() }}"></span>{{ $site->site_name }}</div>
                                <div class="text-xs text-slate-500">{{ $site->address ?: 'No address' }}</div>
                            </td>
                            <td class="px-4 py-2">{{ $site->contact_name }}<div class="text-xs text-slate-500">{{ $site->contact_phone }}</div></td>
                            <td class="px-4 py-2">{{ $site->workWeekLabel() }}</td>
                            <td class="px-4 py-2">{{ $site->active_assignments_count }}</td>
                            <td class="px-4 py-2 text-right"><a href="{{ route('admin.sites.edit', $site) }}" class="text-indigo-600 hover:underline font-medium">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No sites yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $sites->links() }}</div>
    </x-card>
</x-app-layout>
