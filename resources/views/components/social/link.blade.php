{{-- Kalau URL belum diisi (config/jatrilrun.php / .env), klik akan membuka modal "Tautan sosial belum dihubungkan". --}}
@props(['network'])

@php $url = config("jatrilrun.social.{$network}"); @endphp

<a
    @if ($url)
        href="{{ $url }}" target="_blank" rel="noopener noreferrer"
    @else
        href="#" @click.prevent="$store.socialNotice.show('{{ $network }}')"
    @endif
    {{ $attributes }}
>
    {{ $slot }}
</a>
