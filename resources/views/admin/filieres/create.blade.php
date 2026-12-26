@extends('layouts.app')

@section('title', 'Nouvelle filière')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.form', [
        'title' => 'Nouvelle filière',
        'backUrl' => '/admin/filieres',
        'codeMax' => 20,
        'selects' => [
            ['department_id', 'Département *', false, true, ['Génie Électrique']],
            ['responsible_ids[]', 'Responsables', true, false, ['Agossou Sena']],
        ],
    ])
@endsection
