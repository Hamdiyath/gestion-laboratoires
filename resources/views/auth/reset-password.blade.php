<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Choisir un nouveau mot de passe' }} - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f4f7f5] p-6 text-sm text-slate-900">
    <main class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 md:p-11">
        <h1 class="text-2xl font-bold text-[#0e3b2e]">{{ $title ?? 'Choisir un nouveau mot de passe' }}</h1>
        <p class="mt-1 text-xs text-slate-500">8 caractères minimum</p>

        @foreach(['password', 'email'] as $key)
            @if($errors->has($key))
                <p role="alert" class="mt-3 text-xs text-red-600">{{ $errors->first($key) }}</p>
            @endif
        @endforeach

        <form method="POST" action="{{ $action ?? '#' }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token ?? 'exemple-token' }}">
            <input type="hidden" name="email" value="{{ $email ?? 'exemple@example.com' }}">
            <label class="mt-5 block text-xs text-slate-500">Nouveau mot de passe
                <input type="password" name="password" autocomplete="new-password" minlength="8" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>
            <label class="mt-5 block text-xs text-slate-500">Confirmer le mot de passe
                <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>
            <button type="submit" class="mt-5 w-full rounded-lg bg-[#12805c] py-2.5 font-bold text-white">Enregistrer le mot de passe</button>
        </form>

        <a href="{{ Route::has('login') ? route('login') : '#' }}" class="mt-5 inline-block text-[#12805c]">Retour à la connexion</a>
    </main>
</body>
</html>
