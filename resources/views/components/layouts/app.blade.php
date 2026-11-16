@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    {{-- Provisional shell: the shared layout and navigation belong to member 4. --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('incidents.index') }}" class="font-semibold tracking-tight">{{ config('app.name') }}</a>
                <nav class="flex gap-4 text-sm">
                    @php($inInventory = request()->routeIs('equipment.*', 'consumables.*', 'inventory.*'))
                    <a href="{{ route('equipment.index') }}" @class([
                        'py-1',
                        'font-medium text-slate-900' => $inInventory,
                        'text-slate-500 hover:text-slate-900' => ! $inInventory,
                    ])>Inventaire</a>
                    <a href="{{ route('incidents.index') }}" @class([
                        'py-1',
                        'font-medium text-slate-900' => request()->routeIs('incidents.*'),
                        'text-slate-500 hover:text-slate-900' => ! request()->routeIs('incidents.*'),
                    ])>Incidents</a>
                </nav>
            </div>

            <div class="flex items-center gap-3 text-sm">
                <span class="text-slate-600">
                    {{ auth()->user()->name }}
                    <span class="text-slate-400">· {{ auth()->user()->role->label() }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900">Se déconnecter</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
