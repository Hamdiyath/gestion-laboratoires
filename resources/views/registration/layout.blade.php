<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center bg-[#0a1730] px-4 py-10 text-sm text-slate-900">
    <main class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
        <div class="h-1.5 bg-gradient-to-r from-[#123c80] via-[#2f7be0] to-[#6cc0ff]"></div>
        <div class="px-7 py-9 sm:px-10">
            <div class="text-center">
                <img src="{{ asset('images/logo1.png') }}" alt="Logo INSTI" class="mx-auto size-20 object-contain">
                <h1 class="mt-3 text-2xl font-bold text-[#0e1f3b]">Inscription</h1>
            </div>

            @if(session('status'))
                <p role="status" class="mt-6 rounded-xl bg-blue-50 px-4 py-3 text-[#123c80]">{{ session('status') }}</p>
            @endif

            @yield('content')

            <p class="mt-6 text-center"><a href="{{ route('login') }}" class="font-semibold text-[#123c80] hover:underline">Retour à la connexion</a></p>
        </div>
    </main>
</body>
</html>
