@extends('layouts.admin')

@section('title', 'Edit Admin')

@section('content')
    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">Superadmin / Admin Management</p>
        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Edit Admin</h1>
            <p class="text-body text-ink-soft">Tinjau penugasan dan akses sebelum menyimpan perubahan.</p>
        </div>
        @include('superadmin.partials.admin-form', ['mode' => 'edit', 'id' => $id, 'listUrl' => url('/superadmin/admins')])
    </div>
@endsection
