<x-app-layout title="Notifications">
    <x-slot name="header">Notifications</x-slot>

    <x-card title="Your notifications">
        <x-slot name="actions">
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-sm font-medium text-indigo-600 hover:underline">Mark all read</button></form>
            @endif
        </x-slot>
        <ul class="divide-y -m-4">
            @forelse ($notifications as $n)
                <li class="flex items-start gap-3 px-4 py-3 {{ $n->read_at ? '' : 'bg-indigo-50/50' }}" data-kind="{{ $n->data['kind'] ?? '' }}">
                    <span class="mt-1.5 h-2 w-2 rounded-full shrink-0 {{ $n->read_at ? 'bg-slate-300' : 'bg-indigo-500' }}" aria-hidden="true"></span>
                    <div class="flex-1">
                        <div class="text-sm font-semibold text-slate-900">{{ $n->data['title'] ?? 'Notification' }}</div>
                        <div class="text-sm text-slate-700">{{ $n->data['message'] ?? '' }}</div>
                        <div class="text-xs text-slate-400 mt-0.5">{{ $n->created_at->format('d M Y H:i') }} · {{ $n->created_at->diffForHumans() }}</div>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                        <button class="text-sm text-indigo-600 hover:underline whitespace-nowrap">{{ ! empty($n->data['url']) ? 'Open' : 'Mark read' }}</button>
                    </form>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-500">No notifications yet.</li>
            @endforelse
        </ul>
        <div class="mt-6">{{ $notifications->links() }}</div>
    </x-card>
</x-app-layout>
