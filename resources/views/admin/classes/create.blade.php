@extends('layouts.app')

@section('title', 'Nouvelle classe')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.form', [
        'title' => 'Nouvelle classe',
        'backUrl' => '/admin/classes',
        'codeMax' => 20,
        'selects' => [
            ['filiere_id', 'Filière *', false, true, ['Informatique et Télécommunication']],
            ['level', 'Niveau *', false, true, ['Licence 1', 'Licence 2', 'Licence 3']],
        ],
    ])
@endsection
