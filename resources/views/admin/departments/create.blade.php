@extends('layouts.app')

@section('title', 'Nouveau département')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.form', [
        'title' => 'Nouveau département',
        'backUrl' => '/admin/departments',
        'codeMax' => 10,
        'selects' => [['head_id', 'Chef de département', false, false, ['Dossou Afi']]],
    ])
@endsection
