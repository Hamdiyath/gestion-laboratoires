@props(['active'])

@php
    $tabs = [
        'equipment' => ['label' => 'Matériel durable', 'url' => route('equipment.index')],
        'consumables' => ['label' => 'Consommables', 'url' => route('consumables.index')],
    ];

    if (auth()->user()->managesInventory()) {
        $tabs['import'] = ['label' => 'Import Excel', 'url' => route('inventory.import.create')];
    }
@endphp

<nav class="mb-6 flex gap-1 border-b border-slate-200 text-sm" aria-label="Inventaire">
    @foreach ($tabs as $key => $tab)
        <a href="{{ $tab['url'] }}" @if ($key === $active) aria-current="page" @endif @class([
            '-mb-px border-b-2 px-3 py-2',
            'border-slate-900 font-medium text-slate-900' => $key === $active,
            'border-transparent text-slate-500 hover:text-slate-900' => $key !== $active,
        ])>{{ $tab['label'] }}</a>
    @endforeach
</nav>
