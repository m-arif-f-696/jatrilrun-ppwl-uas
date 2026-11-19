import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

export default (detailBaseUrl) => ({
    form: { name: '', email: '', password: '' },
    errors: {},
    isSubmitting: false,

    validate() {
        const errors = {};
        const { name, email, password } = this.form;

        if (!name.trim()) errors.name = 'Nama wajib diisi.';
        if (!email.trim()) errors.email = 'Email wajib diisi.';
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) errors.email = 'Format email tidak valid.';
        if (!password) errors.password = 'Password wajib diisi.';
        else if (password.length < 8) errors.password = 'Password minimal 8 karakter.';

        this.errors = errors;
        return Object.keys(errors).length === 0;
    },

    async submit() {
        if (!this.validate()) return;

        this.isSubmitting = true;

        try {
            const response = await api.post('/api/admin', {
                name: this.form.name.trim(),
                email: this.form.email.trim(),
                password: this.form.password,
            });

            // Setelah dibuat, arahkan ke halaman detail admin untuk menambah event & organizer.
            window.location.href = `${detailBaseUrl}/${response.data.data.id}/detail`;
        } catch (error) {
            const { errors, message } = parseHttpError(error);
            this.errors = {
                ...Object.fromEntries(Object.entries(errors ?? {}).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])),
                form: message,
            };
        } finally {
            this.isSubmitting = false;
        }
    },
});
