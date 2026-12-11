<x-guest-layout>
    <h1 class="text-2xl font-bold text-slate-900">Sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Use the account given by your administrator.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" x-data="{ email: @js(old('email', '')), password: '', show: false }">
        @csrf
        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" x-model="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                <button type="button" class="text-xs font-medium text-indigo-600 hover:underline" @click="show = !show" x-text="show ? 'Hide password' : 'Show password'">Show password</button>
            </div>
            <x-text-input id="password" class="block mt-1 w-full" x-bind:type="show ? 'text' : 'password'" type="password" name="password" x-model="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                Keep me signed in
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm text-indigo-600 hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>
        <x-primary-button class="w-full justify-center py-2.5">Sign in</x-primary-button>

        @if (app()->environment('local'))
            <div class="pt-4 border-t border-slate-200" data-demo-accounts>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Demo accounts (local only)</p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach (['Administrator' => 'admin@example.com', 'Operations Manager' => 'manager@example.com', 'Employee (Technician)' => 'tech1@example.com'] as $label => $demoEmail)
                        <button type="button" class="rounded-lg bg-white px-2 py-2 text-xs font-medium text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50"
                                @click="email = '{{ $demoEmail }}'; password = 'password'">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">Fills the form. Password for all demo accounts: <code>password</code>.</p>
            </div>
        @endif
    </form>
</x-guest-layout>
