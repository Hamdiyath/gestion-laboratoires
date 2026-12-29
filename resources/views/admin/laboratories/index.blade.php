@extends('layouts.app')

@section('title', 'Laboratoires')

@section('content')
    @include('admin.partials.ref-list', [
        'title' => 'Laboratoires',
        'base' => 'admin.laboratories',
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
