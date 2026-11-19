import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';
import { Runner, Admin, SuperAdmin } from '../enums/UserRole';
import Alpine from 'alpinejs';
import { getRedirectForRole } from '../utils/user-role';

export default (endpoint) => ({
    items: [],
    meta: null,
    loading: false,
    error: null,

    init() {
        const page = Number(new URLSearchParams(location.search).get('page')) || 1;
        this.load(page, false);

        // dukung tombol back/forward browser
        window.addEventListener('popstate', () => {
            const p = Number(new URLSearchParams(location.search).get('page')) || 1;
            this.load(p, false);
        });
    },

    async load(page = 1, pushUrl = true) {
        this.loading = true;
        this.error = null;

        try {
            const res = await fetch(`${endpoint}?page=${page}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const json = await res.json();
            this.items = json.data;
            this.meta = json.meta;

            if (pushUrl) {
                const url = new URL(location.href);
                url.searchParams.set('page', page);
                history.pushState({}, '', url);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        } catch (e) {
            this.error = 'Gagal memuat data. Silakan coba lagi.';
        } finally {
            this.loading = false;
        }
    },
})
