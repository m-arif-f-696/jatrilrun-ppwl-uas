<div
    x-cloak
    x-show="$store.socialNotice.network"
    x-transition.opacity.duration.150ms
    x-effect="
        document.body.classList.toggle('overflow-hidden', !!$store.socialNotice.network);
        if ($store.socialNotice.network) $nextTick(() => $refs.close.focus());
    "
    @keydown.escape.window="$store.socialNotice.hide()"
    @click.self="$store.socialNotice.hide()"
    class="fixed inset-0 z-60 flex items-center justify-center bg-black/50 p-6"
>
    <div role="dialog" aria-modal="true" aria-labelledby="social-notice-title"
         class="flex w-full max-w-140 flex-col gap-6 rounded-panel bg-surface p-8 text-ink">
        <x-ui.icon name="instagram-logo" x-show="$store.socialNotice.network === 'instagram'" class="size-7" />
        <x-ui.icon name="youtube-logo" x-cloak x-show="$store.socialNotice.network === 'youtube'" class="size-7" />

        <div class="flex flex-col gap-4">
            <h2 id="social-notice-title" class="text-section font-bold">Tautan sosial belum dihubungkan</h2>
            <p class="text-body text-ink-soft">Alamat Instagram dan YouTube resmi belum tersedia pada materi project. Tautan dapat diisi saat handoff.</p>
        </div>

        <x-ui.button x-ref="close" variant="secondary" size="cta" class="w-full" @click="$store.socialNotice.hide()">Tutup</x-ui.button>
    </div>
</div>
