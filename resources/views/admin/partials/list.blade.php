@include('admin.partials.tabs')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">{{ $title }}</h1>
    <a href="{{ url($createUrl) }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Ajouter</a>
</div>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500">
            <tr>
                @foreach([...$headings, 'État', 'Actions'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as [$cells, $active])
                <tr class="border-b border-slate-100">
                    @foreach($cells as $cell)
                        <td class="px-3 py-3">{{ $cell }}</td>
                    @endforeach
                    <td class="px-3 py-3">
                        <span class="rounded-full px-3 py-1 text-xs {{ $active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $active ? 'Actif' : 'Inactif' }}</span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-3">
                        <a href="{{ url(str_replace('create', 'edit', $createUrl)) }}" class="text-[#12805c]">Modifier</a>
                        <button type="button" class="ml-3 text-slate-600">{{ $active ? 'Désactiver' : 'Réactiver' }}</button>
                    </td>
                </tr>
            @empty
                <tr><td class="px-3 py-3">Aucun élément.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
