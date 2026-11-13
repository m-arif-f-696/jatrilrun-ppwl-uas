import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

export default () => ({
    form: { name: '', email: '', password: '', password_confirmation: '', terms: false },
    errors: {},
    message: '',
    loading: false,

    validate() {
        const errors = {};

        if (this.form.password.length < 8) {
            errors.password = 'Password minimal 8 karakter.';
        }
        if (this.form.password !== this.form.password_confirmation) {
            errors.password_confirmation = 'Konfirmasi password tidak sama.';
        }
        if (!this.form.terms) {
            errors.terms = 'Setujui syarat dan kebijakan privasi untuk melanjutkan.';
        }

        return errors;
    },

    async submit() {
        if (this.loading) return;

        this.message = '';
        this.errors = this.validate();
        if (Object.keys(this.errors).length) return;

        this.loading = true;

        try {
            const { name, email, password } = this.form; // jangan kirim role
            await api.get('/sanctum/csrf-cookie');
            await api.post('/api/auth/signup', { name, email, password });

            // Login otomatis supaya /complete-profile bisa dipakai.
            // Kalau backend minta verifikasi email dulu, tampilkan pesan, bukan error.
            try {
                await api.post('/api/auth/signin', { email, password });
            } catch (signinError) {
                const signinResult = parseHttpError(signinError);
                if (/diverifikasi/i.test(signinResult.message)) {
                    this.message = 'Akun berhasil dibuat. Cek email untuk verifikasi, lalu login.';
                    return;
                }
                throw signinError;
            }

            window.location.href = '/complete-profile';
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;

            // Backend membalas 400 { message: 'Email already exists' } untuk email yang sudah dipakai.
            if (error.response?.status === 400 && /exist/i.test(result.message)) {
                this.errors = { email: 'Email sudah terdaftar.' };
                this.message = '';
            }
        } finally {
            this.loading = false;
        }
    },
});