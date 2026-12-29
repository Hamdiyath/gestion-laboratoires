@extends('layouts.app')

@section('title', 'Classes')

@section('content')
    @include('admin.partials.ref-list', [
        'title' => 'Classes',
        'base' => 'admin.classes',
        'columns' => [
            'Code' => fn ($item) => $item->code,
            'Nom' => fn ($item) => $item->name,
            'Filière' => fn ($item) => $item->filiere?->name,
            'Niveau' => fn ($item) => $item->level,
        ],
    ])
@endsection
