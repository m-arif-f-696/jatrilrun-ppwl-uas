@extends('layouts.admin')

@section('title', 'Edit Event')

@section('content')
    {{-- $access: lead (bisa hapus) | view_edit (tanpa hapus). $id dari route. --}}
    @php
        $access = $access ?? 'lead';
        $isLead = $access === 'lead';
        $listUrl = $isLead ? url('/'.request()->segment(1).'/events') : url('/'.request()->segment(1).'/events/access/view-edit');

        // DUMMY: ganti dengan data API (detail event by id) saat endpoint siap.
        $names = [1 => 'Bali Trail Run 2026', 2 => 'Merapi Run 2026', 3 => 'Merapi Run 2027'];
        $name = $names[(int) ($id ?? 1)] ?? 'Bali Trail Run 2026';
        $event = [
            'name' => $name,
            'form' => [
                'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'type' => 'trail', 'organizer' => 'Jatrilrun',
                'start_date' => '2026-10-12', 'end_date' => '2026-10-15', 'location' => 'Bali', 'status' => 'published',
                'latitude' => '-8.4095', 'longitude' => '115.1889', 'description' => 'Annual trail run melalui jalur pegunungan Bali.',
                'refund_deadline' => 'H-14', 'refund_percent' => '80%',
            ],
            'banner' => ['url' => asset('images/events/bali-trail-run.jpg'), 'name' => 'banner-bali-trail-run.jpg'],
            'categories' => [
                [
                    'name' => '30K', 'price' => 'Rp450.000', 'quota' => '300', 'level' => '2',
                    'distance' => '30 km', 'gain' => '1.450 m', 'loss' => '1.280 m', 'peak' => '2.100 m', 'gpx' => 'bali-30k.gpx',
                    'points' => [
                        ['name' => 'Aid station 1', 'km' => 'KM 10', 'elevation' => '850 m', 'cutoff' => '—'],
                        ['name' => 'Checkpoint 1', 'km' => 'KM 15', 'elevation' => '1.120 m', 'cutoff' => '04:00'],
                    ],
                ],
                ['name' => '50K', 'price' => 'Rp750.000', 'quota' => '200', 'level' => '3'],
            ],
        ];
    @endphp

    @include('admin.partials.event-form', [
        'mode' => 'edit',
        'event' => $event,
        'canDelete' => $isLead,
        'listUrl' => $listUrl,
        'afterSave' => $listUrl,
    ])
@endsection
