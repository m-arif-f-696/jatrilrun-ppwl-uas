import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';
export default (endpoint) => ({ 
    stats: {
            total_registrations: 0,
            waiting_registrations: 0,
            checked_in_registrations: 0
        },
    loading: true,
    errors: {},
    message: '',
    async fetchStats() {
        try {
            const response = await api.get(endpoint);
            this.stats = response.data.data ?? response.data;
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = result.errors;
            this.message = result.message;
        } finally {
            this.loading = false;
        }
    }
})
