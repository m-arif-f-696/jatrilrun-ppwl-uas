@extends('layouts.public')

@section('title', 'Contact — Jatrilrun')

@section('content')
<section data-surface="light" class="bg-surface px-6 pb-20 pt-38 lg:px-20">
    <div class="mx-auto flex max-w-[1280px] flex-col gap-10">
        <div class="flex flex-col gap-3">
            <p class="text-label font-medium text-accent">CONTACT US</p>
            <x-ui.page-header title="Ada yang ingin disampaikan?" subtitle="Kirim pertanyaan atau masukan kepada tim Jatrilrun. Kami akan meninjaunya secepatnya." />
        </div>

        @if (session('status'))
            <div role="status" class="rounded-control border border-line bg-surface-subtle px-5 py-4 text-body-sm text-ink">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('contact.store') }}" method="POST" class="flex max-w-3xl flex-col gap-6 rounded-panel border border-line bg-surface p-6 sm:p-8">
            @csrf

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <x-ui.input
                        label="Fullname"
                        name="full_name"
                        autocomplete="name"
                        required
                        :value="old('full_name')"
                    />
                    @error('full_name')
                        <p id="full_name-error" class="text-caption text-error-text">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-col gap-2">
                    <x-ui.input
                        label="Email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        :value="old('email')"
                    />
                    @error('email')
                        <p id="email-error" class="text-caption text-error-text">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-ui.input
                label="Subjek"
                name="subject"
                required
                :value="old('subject')"
            />
            @error('subject')
                <p id="subject-error" class="text-caption text-error-text">{{ $message }}</p>
            @enderror

            <div class="flex flex-col gap-2">
                <label for="message" class="text-label font-medium text-ink">Message</label>
                <textarea
                    id="message"
                    name="message"
                    rows="7"
                    maxlength="5000"
                    required
                    class="w-full rounded-control border border-line bg-surface px-4 py-3 text-body-sm text-ink transition-colors placeholder:text-ink-soft hover:border-line-strong focus:border-brand focus:outline-none aria-invalid:border-error-text"
                    @if ($errors->has('message')) aria-invalid="true" @endif
                    @if ($errors->has('message')) aria-describedby="message-error" @endif
                >{{ old('message') }}</textarea>
                @error('message')
                    <p id="message-error" class="text-caption text-error-text">{{ $message }}</p>
                @enderror
            </div>

            @if ($errors->any())
                <p role="alert" class="text-body-sm text-error-text">Periksa kembali isian yang ditandai sebelum mengirim pesan.</p>
            @endif

            <x-ui.button type="submit" size="cta" class="self-start">Kirim pesan</x-ui.button>
        </form>
    </div>
</section>
@endsection
