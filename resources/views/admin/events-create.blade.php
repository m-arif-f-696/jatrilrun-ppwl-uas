@extends('layouts.admin')

@section('title', 'Tambah event')

@section('content')
    @include('admin.partials.event-form', [
        'mode' => 'create',
        'event' => null,
        'canDelete' => false,
        'listUrl' => url('/'.request()->segment(1).'/events'),
        'afterSave' => url('/'.request()->segment(1).'/events?created=1'),
    ])
@endsection
