import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

// Opsi dropdown tipe kategori (GET /api/categories-type), caption = jarak.
export default (config = {}) => ({
    endpoint: config.endpoint ?? '/api/categories-type',
    types: [],
    loading: false,
    error: null,

    init() {
        this.load();
    },

    get selectOptions() {
        return this.types.map((type) => ({
            value: type.id,
            label: type.name,
            description: `Jarak: ${type.distance_km} km`,
        }));
    },

    findType(id) {
        return this.types.find((type) => String(type.id) === String(id)) ?? null;
    },

    async load() {
        this.loading = true;
        this.error = null;

        try {
            const response = await api.get(this.endpoint);

            this.types = response.data.data ?? [];
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.loading = false;
        }
    },
});
