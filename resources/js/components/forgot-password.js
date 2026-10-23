import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const isEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);

// Modal "Lupa password?" pada halaman Sign In. Memakai POST /api/auth/forgot-password (body: { email }).
export default () => ({
    open: false,
    email: '',
    error: '',
    message: '',
    sent: '',
    loading: false,
    trigger: null,

    show(email = '') {
        this.trigger = document.activeElement;
        this.email = email || '';
        this.error = '';
        this.message = '';
        this.sent = '';
        this.open = true;
        document.body.classList.add('overflow-hidden');
        this.$nextTick(() => this.$refs.email?.focus());
    },

    close() {
        if (!this.open) return;
        this.open = false;
        document.body.classList.remove('overflow-hidden');
        this.trigger?.focus?.();
    },

    async submit() {
        if (this.loading) return;

        this.error = '';
        this.message = '';
        this.sent = '';

        const email = this.email.trim();
        if (!email) { this.error = 'Email wajib diisi.'; return; }
        if (!isEmail(email)) { this.error = 'Gunakan format email yang valid, mis. nama@email.com.'; return; }

        this.loading = true;
        try {
            await api.get('/sanctum/csrf-cookie');
            const { data } = await api.post('/api/auth/forgot-password', { email });
            // Hanya dianggap berhasil setelah server membalas 2xx.
            this.sent = data?.message || 'Tautan reset password telah dikirim. Periksa emailmu.';
        } catch (error) {
            const result = parseHttpError(error);
            this.error = result.errors.email || '';
            this.message = result.message || (this.error ? '' : 'Terjadi kesalahan. Coba lagi nanti.');
        } finally {
            this.loading = false;
        }
    },
});
