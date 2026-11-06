@extends('layouts.admin')

@section('title', 'Detail Organizer')

@section('content')
    {{-- DUMMY: ganti dengan detail penyelenggara by $id dari API. --}}
    @php
        $org = ['name' => 'Jatrilrun', 'tagline' => 'Trail running event organizer', 'email' => 'info@jatrilrun.com', 'phone' => '0812 •••• ••••'];
        $admins = [['Raka', 'Event Manager', true], ['Nadia', 'Race Operations', true]];
        $events = [['Bali Trail Run 2026', '12–15 Oktober 2026 · Bali', 1], ['Merapi Run 2026', '24–25 November 2026 · Sleman', 2]];
    @endphp

    <div class="flex flex-col gap-8">
        <p class="text-caption text-ink-soft">Superadmin / Organizer</p>

        <div class="flex flex-col gap-2">
            <h1 class="text-heading font-bold">{{ $org['name'] }}</h1>
            <p class="text-body text-ink-soft">Profil penyelenggara dan cakupan operasional.</p>
        </div>

        <div class="flex flex-col gap-6 rounded-panel border border-line bg-surface p-6">
            <x-runner.icon name="shield-check" class="size-9" />
            <p class="text-section font-bold">{{ $org['tagline'] }}</p>
            <div class="grid gap-6 md:grid-cols-2">
                <div class="flex flex-col gap-1.5"><p class="text-caption text-ink-soft">Email</p><p class="text-label font-medium">{{ $org['email'] }}</p></div>
                <div class="flex flex-col gap-1.5"><p class="text-caption text-ink-soft">Telepon</p><p class="text-label font-medium">{{ $org['phone'] }}</p></div>
            </div>
        </div>

        <h2 class="text-section font-bold">Admin penyelenggara</h2>
        <div class="overflow-hidden rounded-control border border-line bg-surface">
            <div class="grid grid-cols-[1fr_1.3fr_0.7fr] bg-surface-subtle text-caption text-ink-soft">
                <p class="px-4 py-3.5">Nama</p><p class="px-4 py-3.5">Peran operasional</p><p class="px-4 py-3.5">Status</p>
            </div>
            @foreach ($admins as [$n, $r, $active])
                <div class="grid min-h-16 grid-cols-[1fr_1.3fr_0.7fr] items-center border-t border-line text-body-sm first:border-t-0">
                    <p class="px-4 py-3">{{ $n }}</p>
                    <p class="px-4 py-3">{{ $r }}</p>
                    <div class="px-4 py-3"><span class="inline-flex h-7 items-center rounded-full border border-success-bg bg-success-bg px-2 text-caption text-on-solid">Active</span></div>
                </div>
            @endforeach
        </div>

        <h2 class="text-section font-bold">Event yang dikelola</h2>
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($events as [$n, $meta, $id])
                <div class="flex flex-col items-start gap-4 rounded-card border border-line bg-surface p-6">
                    <p class="text-title font-bold">{{ $n }}</p>
                    <p class="text-body-sm text-ink-soft">{{ $meta }}</p>
                    <x-runner.button :href="url('/superadmin/events/'.$id.'/edit')" variant="secondary" class="w-full sm:w-50">Lihat event</x-runner.button>
                </div>
            @endforeach
        </div>

        <div><x-runner.button :href="url('/superadmin/organizers')" class="w-full sm:w-64">Kembali ke organizer</x-runner.button></div>
    </div>
@endsection
