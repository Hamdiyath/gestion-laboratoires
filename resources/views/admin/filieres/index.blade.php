@extends('layouts.app')

@section('title', 'Filières')

@section('content')
    @include('admin.partials.ref-list', [
        'title' => 'Filières',
        'base' => 'admin.filieres',
        'columns' => [
            'Code' => fn ($item) => $item->code,
            'Nom' => fn ($item) => $item->name,
            'Département' => fn ($item) => $item->department?->name,
        ],
    ])
@endsection
