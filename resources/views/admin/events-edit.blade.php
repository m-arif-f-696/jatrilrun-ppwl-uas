@extends('layouts.admin')

@section('title', 'Edit Event')

@section('content')
    {{-- $access: lead (bisa hapus) | view_edit (tanpa hapus). $slug dari route; data event diambil dari GET /api/events/{slug}. --}}
    @php
        $access = $access ?? 'lead';
        $isLead = $access === 'lead';
        $listUrl = $isLead ? url('/'.request()->segment(1).'/events') : url('/'.request()->segment(1).'/events/access/view-edit');
    @endphp

    @include('admin.partials.event-form', [
        'mode' => 'edit',
        'event' => null,
        'slug' => $slug,
        'canDelete' => $isLead,
        'listUrl' => $listUrl,
        'afterSave' => $listUrl,
    ])
@endsection
