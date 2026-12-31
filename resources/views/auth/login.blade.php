<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Se connecter - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .fond {
            background-color: #0a1730;
            background-image:
                radial-gradient(60rem 40rem at 12% 8%, rgba(47, 111, 214, .45), transparent 65%),
                radial-gradient(50rem 36rem at 92% 96%, rgba(56, 160, 255, .28), transparent 65%),
                url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160' fill='none' stroke='%237fb0ff' stroke-opacity='.13'%3E%3Cpath d='M0 40h46l18 18h38M160 120h-44l-18-18H62M40 160v-42l16-16M120 0v42l-16 16'/%3E%3Ccircle cx='106' cy='58' r='4'/%3E%3Ccircle cx='58' cy='102' r='4'/%3E%3Ccircle cx='46' cy='40' r='2'/%3E%3Ccircle cx='116' cy='120' r='2'/%3E%3C/svg%3E");
        }
        .carte { box-shadow: 0 30px 80px -20px rgba(2, 10, 30, .7); }
        .champ { transition: border-color .2s, box-shadow .2s; }
        .champ:focus-within { border-color: #2563c9; box-shadow: 0 0 0 4px rgba(37, 99, 201, .15); }
    </style>
</head>
<body class="fond flex min-h-screen flex-col items-center justify-center px-4 py-10 text-sm text-slate-900">
    <main class="carte w-full max-w-md overflow-hidden rounded-3xl bg-white">
        <div class="h-1.5 bg-gradient-to-r from-[#123c80] via-[#2f7be0] to-[#6cc0ff]"></div>

        <div class="px-7 py-9 sm:px-10">
            <div class="text-center">
                <img src="{{ asset('images/logo1.png') }}" alt="Logo INSTI" class="mx-auto size-20 object-contain">
                <p class="mt-3 text-xs font-bold uppercase tracking-[0.25em] text-[#2563c9]">INSTI-Lokossa</p>
                <h1 class="mt-2 text-2xl font-bold text-[#0e1f3b]">Gestion des laboratoires</h1>
                <p class="mt-2 text-slate-500">Utilisez le compte fourni par l’administrateur.</p>
            </div>

            @if(session('status'))
                <p role="status" class="mt-6 rounded-xl bg-blue-50 px-4 py-3 text-[#123c80]">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-8">
                @csrf

                @if($errors->any())
                    <p role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">{{ $errors->first() }}</p>
                @endif

                <label for="email" class="block font-semibold text-slate-700">Adresse e-mail</label>
                <div class="champ mt-2 flex items-center gap-3 rounded-xl border border-slate-200 px-4">
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="w-full bg-transparent py-3 outline-none">
                </div>

                <label for="password" class="mt-5 block font-semibold text-slate-700">Mot de passe</label>
                <div class="champ mt-2 flex items-center gap-3 rounded-xl border border-slate-200 px-4">
                    <input id="password" type="password" name="password" autocomplete="current-password" required class="w-full bg-transparent py-3 outline-none">
                    <button type="button" id="voir" aria-controls="password" aria-pressed="false" aria-label="Afficher le mot de passe" class="shrink-0 cursor-pointer text-slate-400 hover:text-[#2563c9]">
                        <svg id="oeil-ouvert" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg id="oeil-barre" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path d="m4 4 16 16"/></svg>
                    </button>
                </div>

                <div class="mt-4 text-right">
                    <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="font-semibold text-[#123c80] hover:underline">Mot de passe oublié ?</a>
                </div>

                <button type="submit" class="mt-6 w-full cursor-pointer rounded-xl bg-gradient-to-r from-[#123c80] to-[#2563c9] py-3.5 text-base font-bold text-white shadow-lg hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563c9]">Se connecter</button>
            </form>

            <p class="mt-6 text-center text-slate-500">Pas encore de compte ? <a href="{{ route('registration.create') }}" class="font-bold text-[#123c80] hover:underline">S’inscrire</a></p>
        </div>
    </main>

    <p class="mt-6 max-w-md text-center text-xs text-blue-200">Matériels, travaux pratiques, consommables et incidents suivis au même endroit.</p>

    <script>
        document.getElementById('voir').addEventListener('click', function () {
            const champ = document.getElementById('password');
            const visible = champ.type === 'password';
            champ.type = visible ? 'text' : 'password';
            document.getElementById('oeil-ouvert').classList.toggle('hidden', visible);
            document.getElementById('oeil-barre').classList.toggle('hidden', !visible);
            this.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            this.setAttribute('aria-pressed', visible);
        });
    </script>
</body>
</html>
