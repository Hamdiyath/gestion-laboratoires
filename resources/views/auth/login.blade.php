<x-layouts.guest title="Connexion">
    <h1 class="mb-1 text-xl font-semibold tracking-tight">{{ config('app.name') }}</h1>
    <p class="mb-6 text-sm text-slate-500">Connectez-vous avec votre compte.</p>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Mot de passe</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
            Rester connecté
        </label>

        <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Se connecter</button>
    </form>
</x-layouts.guest>
