@props(['status'])

@php
    $colors = match ($status) {
        \App\Enums\EquipmentStatus::InService => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        \App\Enums\EquipmentStatus::Broken => 'bg-amber-50 text-amber-800 ring-amber-200',
        \App\Enums\EquipmentStatus::Stolen => 'bg-red-50 text-red-700 ring-red-200',
        \App\Enums\EquipmentStatus::Retired => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {$colors}"]) }}>
    {{ $status->label() }}
</span>
