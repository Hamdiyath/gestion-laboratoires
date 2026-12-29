@extends('layouts.app')

@section('title', 'Classe')

@section('content')
    @include('admin.partials.ref-form', [
        'title' => isset($values) ? 'Modifier la classe' : 'Nouvelle classe',
        'base' => 'admin.classes',
        'codeMax' => 20,
        'withLevel' => true,
        'selects' => [['filiere_id', 'Filière *', false, true, $filieres]],
    ])
@endsection
