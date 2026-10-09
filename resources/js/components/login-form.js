import api from '../lib/api';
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
            await api.post('/api/auth/signin', this.form); // TODO: samakan URL dengan backend
            window.location.href = '/'; // TODO: halaman tujuan setelah login
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    },
});
