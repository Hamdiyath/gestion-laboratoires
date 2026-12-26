@extends('layouts.app')

@section('title', 'Départements')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.list', [
        'title' => 'Départements',
        'createUrl' => '/admin/departments/create',
        'headings' => ['Code', 'Nom', 'Chef de département'],
        'rows' => [[['GEI', 'Génie Électrique', 'Dossou Afi'], true]],
    ])
@endsection
