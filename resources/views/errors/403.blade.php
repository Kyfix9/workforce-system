<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Not allowed · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen grid place-items-center bg-slate-100 font-sans text-slate-800 p-6">
    <main class="max-w-md text-center rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        <p class="text-5xl font-bold text-indigo-600">403</p>
        <h1 class="mt-2 text-xl font-semibold">This page is not for your role</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $exception->getMessage() ?: 'You do not have permission to open this page.' }}</p>
        @auth<p class="mt-1 text-xs text-slate-500">Signed in as {{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }}).</p>@endauth
        <a href="{{ url('/dashboard') }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Back to my dashboard</a>
    </main>
</body>
</html>
