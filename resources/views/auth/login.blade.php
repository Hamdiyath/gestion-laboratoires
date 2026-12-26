<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Se connecter - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen bg-[#f4f7f5] text-sm text-slate-900 md:grid-cols-2">
    <section class="bg-[#0e3b2e] p-8 text-emerald-100 md:p-20">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo1.png') }}" alt="Logo INSTI" class="size-16 rounded bg-white object-contain">
            INSTI-Lokossa
        </div>
        <h1 class="mt-8 text-3xl font-bold text-white md:mt-48 md:text-4xl">Les laboratoires</h1>
        <p class="mt-3 max-w-md text-base">Matériels, travaux pratiques, consommables et incidents suivis au même endroit.</p>
    </section>

    <section class="flex items-center justify-center p-6">
        <form method="POST" action="{{ route('login.store') }}" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 md:p-11">
            @csrf
            <h2 class="text-2xl font-bold text-[#0e3b2e]">Se connecter</h2>
            <p class="mt-1 text-xs text-slate-500">Utilisez le compte fourni par l’administrateur.</p>

            @if($errors->any())
                <p role="alert" class="mt-3 text-xs text-red-600">{{ $errors->first() }}</p>
            @endif

            <label class="mt-6 block text-xs text-slate-500">Adresse e-mail
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>
            <label class="mt-5 block text-xs text-slate-500">Mot de passe
                <input type="password" name="password" autocomplete="current-password" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>

            <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="mt-5 inline-block text-[#12805c]">Mot de passe oublié ?</a>
            <button type="submit" class="mt-5 w-full rounded-lg bg-[#12805c] py-2.5 font-bold text-white">Se connecter</button>
        </form>
    </section>
</body>
</html>
