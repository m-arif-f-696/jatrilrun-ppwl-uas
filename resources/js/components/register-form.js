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
            window.location.href = '/complete-profile'; // TODO: tujuan setelah daftar
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    },
});