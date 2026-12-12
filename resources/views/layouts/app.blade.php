<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Workforce Scheduler') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased bg-slate-100 text-slate-800">
<div x-data="{ sidebar: false }" class="min-h-full lg:flex">

    {{-- Sidebar --}}
    <div x-show="sidebar" x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="sidebar = false" x-cloak></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 transform bg-slate-900 text-slate-300 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 flex flex-col">
        <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-3 px-5 h-16 border-b border-slate-800">
            <span class="grid place-items-center h-9 w-9 rounded-lg bg-indigo-500 text-white font-bold">WS</span>
            <span class="leading-tight">
                <span class="block text-sm font-semibold text-white">Workforce Scheduler</span>
                <span class="block text-xs text-slate-400">Sites &amp; leave in one place</span>
            </span>
        </a>
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1" aria-label="Main">
            @foreach ($navLinks ?? [] as $link)
                @php $active = request()->routeIs(...(array) $link['active']); @endphp
                <a href="{{ route($link['route']) }}"
                   @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                           'bg-slate-800 text-white' => $active, 'hover:bg-slate-800/60 hover:text-white' => ! $active])
                   @if($active) aria-current="page" @endif>
                    <x-icon :name="$link['icon']" class="h-5 w-5 shrink-0" />
                    <span class="flex-1">{{ $link['label'] }}</span>
                    @if (! empty($link['count']))
                        <span @class(['min-w-[1.5rem] rounded-full px-2 py-0.5 text-center text-xs font-semibold',
                                      'bg-red-500 text-white' => ($link['tone'] ?? '') === 'danger',
                                      'bg-indigo-500 text-white' => ($link['tone'] ?? '') === 'neutral',
                                      'bg-slate-700 text-slate-200' => ($link['tone'] ?? '') === 'muted'])
                              data-counter="{{ $link['route'] }}">{{ $link['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-slate-800 p-3 space-y-1">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-800/60 hover:text-white">
                <x-icon name="user" /> My Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-800/60 hover:text-white">
                    <x-icon name="logout" /> Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 flex items-center gap-4 px-4 sm:px-6">
            <button class="lg:hidden p-2 -ml-2 rounded-md hover:bg-slate-100" @click="sidebar = true" aria-label="Open menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="flex-1 truncate text-lg font-semibold text-slate-900">{{ $header ?? ($title ?? '') }}</h1>

            {{-- Notification bell --}}
            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                <button @click="open = !open" class="relative p-2 rounded-full hover:bg-slate-100" aria-label="Notifications" :aria-expanded="open">
                    <x-icon name="bell" class="h-6 w-6 text-slate-600" />
                    @if ($bellUnread ?? 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[1.25rem] h-5 rounded-full bg-red-500 px-1 text-[11px] font-bold leading-5 text-white text-center">{{ $bellUnread }}</span>
                    @endif
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" x-transition
                     class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl bg-white shadow-xl ring-1 ring-slate-200 overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-3 border-b">
                        <span class="font-semibold text-sm">Notifications @if($bellUnread ?? 0)<span class="text-slate-500 font-normal">({{ $bellUnread }} unread)</span>@endif</span>
                        @if ($bellUnread ?? 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                                <button class="text-xs font-medium text-indigo-600 hover:underline">Mark all read</button>
                            </form>
                        @endif
                    </div>
                    <ul class="max-h-96 overflow-y-auto divide-y">
                        @forelse ($bellLatest ?? [] as $n)
                            <li>
                                <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                                    <button class="w-full text-left px-4 py-3 hover:bg-slate-50 {{ $n->read_at ? '' : 'bg-indigo-50/60' }}">
                                        <span class="block text-sm font-medium text-slate-900">{{ $n->data['title'] ?? 'Notification' }}</span>
                                        <span class="block text-xs text-slate-600 line-clamp-2">{{ $n->data['message'] ?? '' }}</span>
                                        <span class="block text-[11px] text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</span>
                                    </button>
                                </form>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-sm text-center text-slate-500">No notifications yet.</li>
                        @endforelse
                    </ul>
                    <a href="{{ route('notifications.index') }}" class="block text-center text-sm font-medium text-indigo-600 py-2.5 border-t hover:bg-slate-50">View all</a>
                </div>
            </div>

            <div class="hidden sm:block text-right leading-tight">
                <div class="text-sm font-semibold text-slate-900">{{ Auth::user()->name }}</div>
                <div class="text-xs text-slate-500">{{ Auth::user()->roleLabel() }}</div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-6">
            @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent']))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
            @endif
            @error('decision')
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>
            @enderror
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
