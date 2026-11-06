@extends('layouts.admin')

@section('title', 'Detail Runner')

@section('content')
    {{-- DUMMY: ganti dengan data API detail peserta (by id) saat endpoint siap. Data sensitif tetap dimasker. --}}
    @php
        $eventId = $id ?? 1;
        $dash = '—';
        $runners = [
            1 => ['name' => 'Ahmad Ahsin', 'bib' => 'A1023', 'category' => '30K', 'verified' => true, 'paid' => true, 'checkedIn' => false,
                'dob' => '12 Agustus 2004', 'gender' => 'Laki-laki', 'blood' => 'O', 'email' => 'ahmad@email.com',
                'phone' => '0812 •••• ••••', 'nik' => '3273 •••• •••• ••••', 'emergencyName' => 'Dewi · Orang tua', 'emergencyPhone' => '0813 •••• ••••'],
            2 => ['name' => 'Nadia', 'bib' => 'A1024', 'category' => '50K', 'verified' => true, 'paid' => true, 'checkedIn' => true],
            3 => ['name' => 'Raka', 'bib' => 'A1025', 'category' => '30K', 'verified' => false, 'paid' => false, 'checkedIn' => false],
        ];
        $r = $runners[(int) ($runnerId ?? 1)] ?? $runners[1];
        $personal = [
            'Nama lengkap' => $r['name'], 'Tanggal lahir' => $r['dob'] ?? $dash,
            'Gender' => $r['gender'] ?? $dash, 'Golongan darah' => $r['blood'] ?? $dash,
            'Email' => $r['email'] ?? $dash, 'Nomor telepon' => $r['phone'] ?? $dash,
            'NIK / Identitas' => $r['nik'] ?? $dash, 'Kategori' => $r['category'],
        ];
        $emergency = ['Nama / hubungan' => $r['emergencyName'] ?? $dash, 'Nomor telepon' => $r['emergencyPhone'] ?? $dash];
        $badge = 'inline-flex h-7 min-w-20 items-center justify-center rounded-full px-3 text-caption';
    @endphp

    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Event Management</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">Detail Runner</h1>
            <p class="text-body text-ink-soft">{{ $r['name'] }} · Bali Trail Run 2026 · BIB {{ $r['bib'] }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="{{ $badge }} {{ $r['verified'] ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text' }}">{{ $r['verified'] ? 'Verified' : 'Pending' }}</span>
            <span class="{{ $badge }} {{ $r['paid'] ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text' }}">{{ $r['paid'] ? 'Paid' : 'Unpaid' }}</span>
            <span class="px-4 text-caption text-ink-soft">{{ $r['checkedIn'] ? 'Sudah check-in' : 'Belum check-in' }}</span>
        </div>

        <section class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
            <h2 class="text-section font-bold">Data pribadi</h2>
            <dl class="grid gap-x-6 gap-y-6 md:grid-cols-2">
                @foreach ($personal as $label => $value)
                    <div class="flex flex-col gap-1"><dt class="text-caption text-ink-soft">{{ $label }}</dt><dd class="text-body-sm">{{ $value }}</dd></div>
                @endforeach
            </dl>

            <div class="h-px bg-line"></div>

            <h2 class="text-section font-bold">Kontak darurat</h2>
            <dl class="grid gap-x-6 gap-y-6 md:grid-cols-2">
                @foreach ($emergency as $label => $value)
                    <div class="flex flex-col gap-1"><dt class="text-caption text-ink-soft">{{ $label }}</dt><dd class="text-body-sm">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <div>
            <x-runner.button :href="url('/'.request()->segment(1).'/events/'.$eventId.'/runners')" variant="secondary" class="w-full sm:w-60">Kembali ke runners</x-runner.button>
        </div>
    </div>
@endsection
