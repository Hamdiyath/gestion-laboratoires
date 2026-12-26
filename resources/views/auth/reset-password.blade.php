<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - Gestion des laboratoires</title>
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
        <form method="POST" action="{{ $action }}" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 md:p-11">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <h2 class="text-2xl font-bold text-[#0e3b2e]">{{ $title }}</h2>

            @error('email')
                <p role="alert" class="mt-3 text-xs text-red-600">{{ $message }}</p>
            @enderror

            <label class="mt-5 block text-xs text-slate-500">Nouveau mot de passe
                <input type="password" name="password" autocomplete="new-password" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>
            @error('password')
                <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            <label class="mt-5 block text-xs text-slate-500">Confirmation
                <input type="password" name="password_confirmation" autocomplete="new-password" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>

            <button type="submit" class="mt-6 w-full rounded-lg bg-[#12805c] py-2.5 font-bold text-white">Enregistrer</button>
        </form>
    </section>
</body>
</html>
