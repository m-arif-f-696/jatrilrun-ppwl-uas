@extends('layouts.admin')

@section('title', 'Tinjau perubahan kategori')

@section('content')
    {{-- DUMMY: ganti dengan data API permintaan perubahan kategori (by id). --}}
    @include('admin.partials.request-review', [
        'pageTitle' => 'Tinjau perubahan kategori',
        'subtitle' => 'Ahmad Ahsin · Bali Trail Run 2026',
        'heading' => 'Upgrade 30K → 50K',
        'details' => [
            'Kategori awal' => '30K · Rp450.000',
            'Kategori tujuan' => '50K · Rp750.000',
            'Selisih biaya' => '+Rp300.000',
            'Alasan' => 'Ingin pindah ke jarak lebih panjang',
            'Diajukan' => '13 Oktober 2026 · 09.15',
        ],
        'listUrl' => url('/'.request()->segment(1).'/requests'),
    ])
@endsection
