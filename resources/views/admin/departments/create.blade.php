@extends('layouts.app')

@section('title', 'Département')

@section('content')
    @include('admin.partials.ref-form', [
        'title' => isset($values) ? 'Modifier le département' : 'Nouveau département',
        'base' => 'admin.departments',
        'codeMax' => 10,
        'selects' => [['head_id', 'Chef de département', false, false, $heads]],
    ])
@endsection
