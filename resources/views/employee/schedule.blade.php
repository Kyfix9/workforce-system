<x-app-layout title="My Schedule">
    <x-slot name="header">My Schedule</x-slot>

    <x-roster :board="$board" title="My schedule" />

    <div class="grid lg:grid-cols-2 gap-6">
        @foreach (['Upcoming and current' => $upcoming, 'Recent past' => $past] as $heading => $list)
            <x-card :title="$heading" :subtitle="$list->count().' assignment(s)'">
                {{-- Fixed-height box: the list scrolls inside it, the page does not grow. --}}
                <div class="-m-4 max-h-80 overflow-auto rounded-b-xl" data-scroll-box>
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs uppercase text-slate-500 shadow-[0_1px_0_0_theme(colors.slate.200)]"><tr><th class="px-4 py-2">Site</th><th class="px-4 py-2">Dates</th><th class="px-4 py-2">Working days</th></tr></thead>
                        <tbody class="divide-y">
                            @forelse ($list as $a)
                                <tr>
                                    <td class="px-4 py-2"><div class="font-medium">{{ $a->site->site_name }}</div><div class="text-xs text-slate-500">{{ $a->site->address }}</div></td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $a->dateLabel() }}</td>
                                    <td class="px-4 py-2">{{ $a->workingDays() }} @if($a->site->isSunToThu())<span class="text-xs text-slate-500">(Sun–Thu)</span>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-4 text-slate-500">Nothing here.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endforeach
    </div>
</x-app-layout>
