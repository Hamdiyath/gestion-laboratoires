@extends('layouts.app')

@section('title', 'Laboratoires')

@section('content')
    @include('admin.partials.ref-list', [
        'title' => 'Laboratoires',
        'base' => 'admin.laboratories',
        'canCreate' => app(\App\Services\Referentials\LaboratoryService::class)->canCreate(auth()->user()),
        'canManage' => fn ($item) => app(\App\Services\Referentials\LaboratoryService::class)->canManage(auth()->user(), $item),
        'columns' => [
            'Code' => fn ($item) => $item->code,
            'Nom' => fn ($item) => $item->name,
            'Département' => fn ($item) => $item->department?->name,
            'Localisation' => fn ($item) => $item->location,
            'Chef de laboratoire' => fn ($item) => $item->users
                ->filter(fn ($user) => $user->hasRole(\App\Enums\RoleName::LaboratoryHead))
                ->map(fn ($user) => $user->name.' '.$user->first_name)
                ->implode(', '),
        ],
    ])
@endsection
