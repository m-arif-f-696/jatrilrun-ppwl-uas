@extends('layouts.admin')

@section('title', 'Tinjau refund')

@section('content')
    {{-- DUMMY: ganti dengan data API permintaan refund (by id). --}}
    @include('admin.partials.request-review', [
        'pageTitle' => 'Tinjau refund',
        'subtitle' => 'Nadia · Bali Trail Run 2026',
        'heading' => 'Refund kategori 50K',
        'details' => [
            'Pembayaran awal' => 'Rp750.000',
            'Kebijakan' => '80% · Batas H-14',
            'Estimasi refund' => 'Rp600.000',
            'Alasan' => 'Tidak dapat mengikuti event',
            'Diajukan' => '13 Oktober 2026 · 09.15',
        ],
        'listUrl' => url('/'.request()->segment(1).'/requests'),
    ])
@endsection
