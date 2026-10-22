<footer data-surface="inverse" class="flex flex-col items-center gap-6 bg-inverse p-8 text-inverse-ink">
    <img src="{{ asset('images/logo/logo-light.svg') }}" alt="Jatrilrun" class="h-[79px] w-[168px]">

    <nav aria-label="Footer" class="flex flex-wrap justify-center gap-2">
        @foreach ([['Home', url('/')], ['Event', url('/events')], ['Result', url('/results')], ['FAQ', url('/faq')]] as [$label, $href])
            <a href="{{ $href }}" class="inline-flex h-11 w-26 items-center justify-center rounded-full px-3 text-label font-medium transition-colors active:bg-brand-soft active:text-ink">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="flex gap-3">
        @foreach (['instagram' => 'Instagram', 'youtube' => 'YouTube'] as $network => $name)
            <x-social.link :network="$network" aria-label="{{ $name }}" class="flex size-11 items-center justify-center rounded-full bg-surface text-ink transition-colors active:bg-brand-soft">
                <x-ui.icon :name="$network . '-logo'" class="size-5" />
            </x-social.link>
        @endforeach
    </div>

    <p class="w-full p-4 text-center text-caption text-on-dark-secondary">Jatrilrun 2026. All Rights Reserved.</p>
</footer>
