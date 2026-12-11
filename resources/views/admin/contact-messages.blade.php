@extends('layouts.admin')

@section('title', 'Pesan Kontak')

@section('content')
    @php
        $messagesForAlpine = $messages->getCollection()->map(fn ($contactMessage) => [
            'id' => $contactMessage->id,
            'full_name' => $contactMessage->full_name,
            'email' => $contactMessage->email,
            'subject' => $contactMessage->subject,
            'message' => $contactMessage->message,
            'created_at' => $contactMessage->created_at->toIso8601String(),
            'read_at' => $contactMessage->read_at?->toIso8601String(),
        ])->values();
        $readUrlTemplate = route($readRoute, ['contactMessage' => '__CONTACT_MESSAGE_ID__']);
    @endphp

    <div class="-m-4 flex min-h-[calc(100vh-var(--size-navbar))] flex-col gap-8 overflow-x-clip bg-surface-subtle p-4 sm:-m-6 sm:p-6 lg:-m-10 lg:p-10"
        x-data="adminContactMessages({
            messages: @js($messagesForAlpine),
            unreadCount: @js($unreadMessages),
            readUrlTemplate: @js($readUrlTemplate),
        })"
        @keydown.escape.window="closeDetail()">
        <p class="text-caption text-ink-soft">{{ request()->is('superadmin*') ? 'Superadmin' : 'Admin' }} / Pesan Kontak</p>

        <header class="flex flex-col gap-2">
            <h1 class="text-heading font-bold text-ink">Pesan Kontak</h1>
            <p class="text-body text-ink-soft">Semua pesan yang dikirim melalui form kontak publik.</p>
        </header>

        <div class="grid gap-6 sm:grid-cols-2">
            <article class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                <p class="text-body-sm text-ink-soft">Total pesan</p>
                <p class="text-heading font-bold text-ink">{{ $totalMessages }}</p>
                <p class="text-caption text-ink-soft">Seluruh pesan dari pengunjung</p>
            </article>
            <article class="flex flex-col gap-3 rounded-card border border-line bg-surface p-6">
                <p class="text-body-sm text-ink-soft">Belum dibaca</p>
                <p class="text-heading font-bold text-ink" x-text="unreadCount">{{ $unreadMessages }}</p>
                <p class="text-caption text-ink-soft">Pesan yang belum dibuka admin</p>
            </article>
        </div>

        @if ($messages->isNotEmpty())
            {{-- Tabel Pesan --}}
        <div class="w-full max-w-full overflow-x-auto rounded-2xl border border-line bg-surface shadow-xs transition-opacity duration-200">
            <div class="min-w-220">
                {{-- Header: Rata tengah kecuali kolom pertama, proporsi kolom eksplisit tanpa 'auto' --}}
                <div class="grid h-12 grid-cols-[1.3fr_1.5fr_1.6fr_1.2fr_1.1fr_1fr] items-center bg-surface-subtle px-6 text-center text-caption text-ink-soft">
                    <span class="text-left">Pengirim</span>
                    <span>Subjek</span>
                    <span>Email</span>
                    <span>Dikirim</span>
                    <span>Status</span>
                    <span>Aksi</span>
                </div>

                @forelse ($messages as $contactMessage)
                    <div class="grid min-h-18 grid-cols-[1.3fr_1.5fr_1.6fr_1.2fr_1.1fr_1fr] items-center border-t border-line px-6 py-3 text-center text-body-sm transition-all duration-200 ease-out"
                        :class="activeMessageId === '{{ $contactMessage->id }}' && drawerOpen
                            ? 'bg-[#FAECE3] border-l-4 border-l-brand'
                            : 'border-l-4 border-l-transparent hover:bg-surface-subtle/50'">
                        
                        <span class="min-w-0 truncate pr-2 text-left font-medium text-ink" title="{{ $contactMessage->full_name }}">
                            {{ $contactMessage->full_name ?: '—' }}
                        </span>
                        
                        <span class="min-w-0 truncate px-2 text-ink" title="{{ $contactMessage->subject }}">
                            {{ $contactMessage->subject ?: '—' }}
                        </span>
                        
                        <span class="min-w-0 truncate px-2 text-ink" title="{{ $contactMessage->email }}">
                            {{ $contactMessage->email ?: '—' }}
                        </span>
                        
                        <time datetime="{{ $contactMessage->created_at->toIso8601String() }}" class="text-ink-soft">
                            {{ $contactMessage->created_at->format('d M Y, H:i') }}
                        </time>

                        {{-- Badge Status --}}
                        <span class="flex justify-center">
                            <span
                                class="inline-flex h-7 items-center justify-center rounded-full px-3.5 text-caption font-medium transition-colors"
                                :class="isRead('{{ $contactMessage->id }}') ? 'bg-success-bg text-on-solid' : 'bg-warning-bg text-warning-text'"
                                x-text="isRead('{{ $contactMessage->id }}') ? 'Sudah dibaca' : 'Belum dibaca'">
                                {{ $contactMessage->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}
                            </span>
                        </span>

                        {{-- Tombol Aksi --}}
                        <span class="flex justify-center">
                        <button
                        type="button"
                        @click="openDetail('{{ $contactMessage->id }}')"
                        class="h-9 cursor-pointer rounded-xl border border-line bg-surface px-4 text-caption font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle active:scale-95">
                        Detail
                        </button>

                        </span>
                    </div>
                @empty
                    <p class="p-8 text-center text-body-sm text-ink-soft">
                        Belum ada pesan masuk pada tab ini.
                    </p>
                @endforelse
            </div>
        </div>
         

            {{ $messages->links() }}
        @else
            <div class="rounded-panel border border-line bg-surface px-6 py-16 text-center">
                <h2 class="text-title font-bold text-ink">Belum ada pesan kontak.</h2>
                <p class="mt-2 text-body text-ink-soft">Pesan dari pengunjung akan muncul di halaman ini.</p>
            </div>
        @endif

        <x-ui.confirm-modal
            show="detailOpen"
            close="closeDetail()"
            on-confirm="closeDetail()"
            loading="markingRead"
            icon="envelope-simple"
            title="Detail pesan"
            description="Informasi lengkap pesan dari pengunjung."
            confirm-label="Tutup"
            :cancel-label="null">
            <template x-if="selectedMessage">
                <div class="flex flex-col gap-5">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-caption text-ink-soft">Nama pengirim</dt>
                            <dd class="mt-1 break-words text-body-sm font-semibold text-ink" x-text="selectedMessage.full_name"></dd>
                        </div>
                        <div>
                            <dt class="text-caption text-ink-soft">Email</dt>
                            <dd class="mt-1 break-all text-body-sm font-semibold text-ink">
                                <a class="text-accent underline" x-bind:href="'mailto:' + selectedMessage.email" x-text="selectedMessage.email"></a>
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-caption text-ink-soft">Subjek</dt>
                            <dd class="mt-1 break-words text-body-sm font-semibold text-ink" x-text="selectedMessage.subject"></dd>
                        </div>
                        <div>
                            <dt class="text-caption text-ink-soft">Dikirim</dt>
                            <dd class="mt-1 text-body-sm font-semibold text-ink" x-text="new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(selectedMessage.created_at))"></dd>
                        </div>
                        <div>
                            <dt class="text-caption text-ink-soft">Status</dt>
                            <dd class="mt-1 text-body-sm font-semibold text-ink" x-text="selectedMessage.read_at ? 'Sudah dibaca' : 'Belum dibaca'"></dd>
                        </div>
                    </dl>

                    <div class="flex flex-col gap-2">
                        <h3 class="text-label font-semibold text-ink">Message</h3>
                        <p class="max-h-64 overflow-y-auto whitespace-pre-wrap break-words rounded-control bg-surface-subtle p-4 text-body-sm text-ink" x-text="selectedMessage.message"></p>
                    </div>

                    <div x-cloak x-show="error" class="flex flex-col gap-2" role="alert">
                        <p class="text-body-sm text-error-text" x-text="error"></p>
                        <button type="button" class="self-start cursor-pointer text-caption font-semibold text-accent underline" @click="openDetail(selectedMessage.id)">
                            Coba lagi
                        </button>
                    </div>
                </div>
            </template>
        </x-ui.confirm-modal>
    </div>
@endsection
