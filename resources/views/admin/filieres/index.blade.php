@extends('layouts.app')

@section('title', 'Filières')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.list', [
        'title' => 'Filières',
        'createUrl' => '/admin/filieres/create',
        'headings' => ['Code', 'Nom', 'Département', 'Responsable'],
        'rows' => [[['GEI-IT', 'Informatique et Télécommunication', 'Génie Électrique', 'Agossou Sena'], true]],
    ])
@endsection
