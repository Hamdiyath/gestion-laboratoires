<div class="mb-4 flex flex-wrap gap-2">
    @foreach(['users' => 'Utilisateurs', 'departments' => 'Départements', 'filieres' => 'Filières', 'classes' => 'Classes', 'registry/import' => 'Import du registre', 'laboratories' => 'Laboratoires', 'audit-logs' => 'Journal'] as $path => $label)
        <a href="{{ url('/admin/'.$path) }}" class="rounded-full border px-4 py-1 {{ request()->is('admin/'.$path.'*') ? 'border-[#123c80] bg-[#123c80] text-white' : 'border-slate-300 bg-white text-slate-600' }}">{{ $label }}</a>
    @endforeach
</div>
