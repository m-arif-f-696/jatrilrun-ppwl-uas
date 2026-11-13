import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

// Halaman "Reset password". Token dan email datang dari tautan di email: /reset-password?token=...&email=...
// Memakai POST /api/auth/reset-password (body: token, email, password, password_confirmation).
export default () => ({
    token: '',
    email: '',
    form: { password: '', password_confirmation: '' },
    errors: {},
    message: '',
    done: false,
    loading: false,

    init() {
        const q = new URLSearchParams(window.location.search);
        this.token = q.get('token') ?? '';
        // Tanda "+" di email (mis. nama+tes@gmail.com) terbaca sebagai spasi oleh URLSearchParams.
        this.email = (q.get('email') ?? '').replace(/ /g, '+');

        if (!this.token || !this.email) {
            this.message = 'Tautan reset tidak valid. Minta tautan baru dari halaman masuk.';
        }
    },

    async submit() {
        if (this.loading || !this.token || !this.email) return;

        this.errors = {};
        this.message = '';

        const { password, password_confirmation } = this.form;
        if (password.length < 8) { this.errors.password = 'Gunakan minimal 8 karakter.'; return; }
        if (password !== password_confirmation) { this.errors.password_confirmation = 'Konfirmasi password tidak sama.'; return; }

        this.loading = true;
        try {
            await api.get('/sanctum/csrf-cookie');
            await api.post('/api/auth/reset-password', {
                token: this.token,
                email: this.email,
                password,
                password_confirmation,
            });
            this.done = true;
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    },
});
