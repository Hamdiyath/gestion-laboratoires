@extends('layouts.app')

@section('title', 'Départements')

@section('content')
    @include('admin.partials.ref-list', [
        'title' => 'Départements',
        'base' => 'admin.departments',
        'columns' => [
            'Code' => fn ($item) => $item->code,
            'Nom' => fn ($item) => $item->name,
            'Chef de département' => fn ($item) => trim($item->head?->name.' '.$item->head?->first_name),
        ],
    ])
@endsection
