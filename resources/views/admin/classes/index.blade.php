@extends('layouts.app')

@section('title', 'Classes')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.list', [
        'title' => 'Classes',
        'createUrl' => '/admin/classes/create',
        'headings' => ['Code', 'Nom', 'Filière', 'Niveau'],
        'rows' => [[['GEI-IT-3', 'GEI-IT 3', 'Informatique et Télécommunication', 'Licence 3'], true]],
    ])
@endsection
