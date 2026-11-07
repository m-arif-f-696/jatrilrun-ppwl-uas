import api from '../lib/api';
import { homeForUser } from '../lib/auth';
import { parseHttpError } from '../lib/http-error';

export default () => ({
    form: { email: '', password: '', remember: false },
    errors: {},
    message: '',
    loading: false,

    async submit() {
        if (this.loading) return;

        this.loading = true;
        this.errors = {};
        this.message = '';

        try {
            await api.get('/sanctum/csrf-cookie');
            // Backend hanya menerima email & password (remember belum didukung).
            await api.post('/api/auth/signin', { email: this.form.email, password: this.form.password });

            // Ambil user dari session: respons signin belum membawa profile_status yang benar.
            const { data } = await api.get('/api/auth/session');
            window.location.href = homeForUser(data?.data);
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    },
});
