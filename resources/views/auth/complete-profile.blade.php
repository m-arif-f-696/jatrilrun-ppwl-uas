@extends('layouts.auth')

@section('title', 'Lengkapi profil — Jatrilrun')

@section('form')
<form x-data="profileSetup" @submit.prevent="next()" novalidate class="flex flex-col gap-6">
    <header class="flex flex-col gap-2">
        <h1 class="text-heading font-bold" x-text="title">Lengkapi profil runner.</h1>
        <p class="text-body text-ink-soft" x-text="`Langkah ${step} dari ${total} · ${subtitle}`">Langkah 1 dari 3 · Data dasar</p>
    </header>

    <x-ui.step-pill class="self-start" x-text="progress">01 / 03</x-ui.step-pill>

    <x-ui.alert message="message" />

    {{-- Langkah 1: Data dasar --}}
    <div x-show="step === 1" class="flex flex-col gap-6">
        <x-ui.input label="Nama lengkap" name="name" placeholder="Nama sesuai identitas"
            hint="Gunakan nama yang sama dengan identitas resmi."
            autocomplete="name" x-model="form.name" error="errors.name" />

        <x-ui.input label="Tanggal lahir" name="date_of_birth" type="date" max="{{ now()->toDateString() }}"
            autocomplete="bday" x-model="form.date_of_birth" error="errors.date_of_birth" />

        <x-ui.select label="Gender" name="gender"
            :options="['' => 'Pilih gender', 'male' => 'Laki-laki', 'female' => 'Perempuan']"
            x-model="form.gender" error="errors.gender" />

        <x-ui.notice title="Data peserta untuk kebutuhan race">Profil membantu proses registrasi, verifikasi, dan keselamatan saat event.</x-ui.notice>
    </div>

    {{-- Langkah 2: Kontak & identitas --}}
    <div x-cloak x-show="step === 2" class="flex flex-col gap-6">
        <x-ui.input label="Nomor telepon" name="no_telp" type="tel" inputmode="tel" placeholder="0812 0000 0000"
            autocomplete="tel" x-model="form.no_telp" error="errors.no_telp" />

        <x-ui.input label="NIK / Nomor identitas" name="id_card" inputmode="numeric" placeholder="Nomor sesuai identitas resmi"
            autocomplete="off" x-model="form.id_card" error="errors.id_card" />

        <x-ui.select label="Golongan darah" name="blood_type"
            :options="['' => 'Pilih golongan darah', 'A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O']"
            x-model="form.blood_type" error="errors.blood_type" />
    </div>

    {{-- Langkah 3: Kontak darurat --}}
    <div x-cloak x-show="step === 3" class="flex flex-col gap-6">
        <x-ui.input label="Nama kontak" name="contact_name" placeholder="Nama kontak darurat"
            autocomplete="off" x-model="form.contact_name" error="errors.contact_name" />

        <x-ui.input label="Hubungan" name="relationship" placeholder="Mis. orang tua, pasangan, saudara"
            autocomplete="off" x-model="form.relationship" error="errors.relationship" />

        <x-ui.input label="Nomor telepon kontak" name="phone_number" type="tel" inputmode="tel" placeholder="0813 0000 0000"
            autocomplete="off" x-model="form.phone_number" error="errors.phone_number" />

        <x-ui.notice title="Pastikan kontak dapat dihubungi">Beri tahu kontak darurat bahwa kamu mencantumkannya untuk kebutuhan event.</x-ui.notice>
    </div>

    <x-ui.button type="submit" class="w-full" x-bind:disabled="loading">
        <span x-show="!loading" x-text="nextLabel">Lanjut: kontak &amp; identitas</span>
        <span x-cloak x-show="loading">Menyimpan…</span>
    </x-ui.button>

    <x-ui.link-pill class="w-full" @click="back()">Kembali</x-ui.link-pill>
</form>
@endsection
