@extends('layouts.app')

@section('title', 'Filière')

@section('content')
    @include('admin.partials.ref-form', [
        'title' => isset($values) ? 'Modifier la filière' : 'Nouvelle filière',
        'base' => 'admin.filieres',
        'codeMax' => 20,
        'selects' => [
            ['department_id', 'Département *', false, true, $departments],
            ['responsible_ids', 'Responsables', true, false, $responsibles],
        ],
    ])
@endsection
