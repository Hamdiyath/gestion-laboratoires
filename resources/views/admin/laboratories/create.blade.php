@extends('layouts.app')

@section('title', 'Laboratoire')

@section('content')
    @include('admin.partials.ref-form', [
        'title' => isset($values) ? 'Modifier le laboratoire' : 'Nouveau laboratoire',
        'base' => 'admin.laboratories',
        'codeMax' => 20,
        'selects' => [
            ['department_id', 'Département *', false, true, $departments],
            ['user_ids', 'Chefs de laboratoire', true, false, $heads],
        ],
        'withLocation' => true,
    ])
@endsection
