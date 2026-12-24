<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f4f7f5] p-6 text-sm text-slate-900">
    <main class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 md:p-11">
        <h1 class="text-2xl font-bold text-[#0e3b2e]">Mot de passe oublié</h1>
        <p class="mt-1 text-xs text-slate-500">Saisissez votre adresse e-mail pour recevoir un lien.</p>

        @if(session('status'))
            <p role="status" class="mt-4 rounded-lg bg-emerald-100 p-3 text-emerald-800">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ Route::has('password.email') ? route('password.email') : '#' }}">
            @csrf
            <label class="mt-5 block text-xs text-slate-500">Adresse e-mail
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900">
            </label>
            @if($errors->has('email'))
                <p role="alert" class="mt-1 text-xs text-red-600">{{ $errors->first('email') }}</p>
            @endif
            <button type="submit" class="mt-5 w-full rounded-lg bg-[#12805c] py-2.5 font-bold text-white">Envoyer le lien</button>
        </form>

        <a href="{{ Route::has('login') ? route('login') : '#' }}" class="mt-5 inline-block text-[#12805c]">Retour à la connexion</a>
    </main>
</body>
</html>
