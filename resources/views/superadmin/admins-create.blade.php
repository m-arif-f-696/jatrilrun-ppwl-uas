@extends('layouts.admin')

@section('title', 'Tambah Admin')

@section('content')
    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management</p>
        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Tambah Admin</h1>
            <p class="text-body text-ink-soft">Tetapkan akun, cakupan event, dan hak akses dengan jelas.</p>
        </div>
        @include('superadmin.partials.admin-form', ['mode' => 'create', 'id' => null, 'listUrl' => url('/superadmin/admins')])
    </div>
@endsection
