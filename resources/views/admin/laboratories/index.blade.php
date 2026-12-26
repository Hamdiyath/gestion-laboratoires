@extends('layouts.app')

@section('title', 'Laboratoires')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.list', [
        'title' => 'Laboratoires',
        'createUrl' => '/admin/laboratories/create',
        'headings' => ['Code', 'Nom', 'Département', 'Localisation', 'Chef de laboratoire'],
        'rows' => [[['LAB-EL1', 'Labo Élec 1', 'Génie Électrique', 'Bâtiment A', 'Hounkpatin Koffi'], true]],
    ])
@endsection
