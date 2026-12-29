<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Accueil') - Gestion des laboratoires</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f5] text-sm text-slate-900">
    @php
        // Rôles du compte connecté ; valeurs d'exemple tant que la connexion (M1) n'est pas reliée
        $roles = auth()->user()?->roles->pluck('name')->all() ?? ['technical_admin', 'laboratory_head'];

        $all = ['department_head', 'laboratory_head', 'teacher', 'class_head'];
        $managers = ['department_head', 'laboratory_head'];
        $menu = [
            ['Tableau de bord', '/dashboard', $managers],
            ['Laboratoires', '/admin/laboratories', $managers],
            ['Matériels', '/inventory/equipment', $managers],
            ['Consommables', '/inventory/consumables', $managers],
            ['Import / Export Excel', '/inventory/excel', $managers],
            ['Travaux pratiques', '/tp-sessions', $all],
            ['Incidents', '/incidents', ['department_head', 'laboratory_head', 'teacher', 'class_head', 'technical_admin']],
            ['Rapports', '#', ['department_head', 'laboratory_head', 'class_head']],
            ['États de besoins', '/reports/needs', $managers],
            ['Consultation', '/search', $all],
            ['Administration', '/admin/users', ['technical_admin']],
        ];
    @endphp

    <input type="checkbox" id="menu" class="peer sr-only" aria-label="Ouvrir le menu">

    <header class="flex items-center gap-4 bg-[#0e3b2e] px-4 py-3 text-white md:px-9">
        <img src="{{ asset('images/logo2.png') }}" alt="Logo UNSTIM" class="size-12 bg-white object-contain">
        <div class="flex-1">
            <p class="text-base font-bold md:text-lg">Gestion des laboratoires pédagogiques</p>
            <p class="hidden text-xs text-emerald-100 md:block">INSTI-Lokossa · Institut National de Technologie Industrielle</p>
        </div>
        <img src="{{ asset('images/logo1.png') }}" alt="Logo INSTI" class="hidden size-12 bg-white object-contain md:block">
        <label for="menu" class="cursor-pointer text-3xl leading-none md:hidden" aria-hidden="true">☰</label>
    </header>

    @unless($forced ?? false)
    <nav aria-label="Menu principal" class="hidden flex-col border-b border-slate-200 bg-white px-3 peer-checked:flex md:flex md:flex-row md:gap-2 md:overflow-x-auto md:px-9">
        @foreach($menu as [$label, $url, $allowed])
            @if(array_intersect($roles, $allowed))
                <a href="{{ $url === '#' ? '#' : url($url) }}"
                   class="whitespace-nowrap border-l-4 px-4 py-3 md:border-l-0 md:border-b-4 {{ request()->is(ltrim($url, '/').'*') ? 'border-[#12805c] font-bold text-[#12805c]' : 'border-transparent text-slate-600' }}">{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    @endunless

    <main class="p-4 md:px-9 md:py-6">@yield('content')</main>
</body>
</html>
