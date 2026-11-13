import api from '../lib/api';
import { homeForUser } from '../lib/auth';
import { parseHttpError } from '../lib/http-error';
import { Runner, Admin, SuperAdmin } from '../enums/UserRole';
import Alpine from 'alpinejs';
import { getRedirectForRole } from '../utils/user-role';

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
            const { data: response } = await api.post('/api/auth/signin', this.form);
            console.log('Login response:', this.form, response);
            // Ambil user & role dari response
            const user = response.data?? response.user ?? response;   // fallback bila struktur berubah
            // ---------- update Alpine store ----------
            if (user) {
                const uStore = Alpine.store('user');
                uStore.name = user.name ?? user.full_name ?? '';
                uStore.role = user.role ?? '';
            }
            // ---------- redirect ----------
            const role = user?.role;

            window.location.href = getRedirectForRole(role); // TODO: halaman tujuan setelah login
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    },
});
