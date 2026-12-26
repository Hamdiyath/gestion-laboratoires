@extends('layouts.app')

@section('title', 'Nouveau laboratoire')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
    @include('admin.partials.form', [
        'title' => 'Nouveau laboratoire',
        'backUrl' => '/admin/laboratories',
        'codeMax' => 20,
        'selects' => [
            ['department_id', 'Département *', false, true, ['Génie Électrique']],
            ['user_ids[]', 'Chefs de laboratoire', true, false, ['Hounkpatin Koffi']],
        ],
        'withLocation' => true,
    ])
@endsection
