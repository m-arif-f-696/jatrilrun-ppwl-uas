import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

// Opsi dropdown penyelenggara: admin hanya melihat organizer yang dia ikuti (GET /api/organizers?adminId={id user}),
// superadmin melihat semua organizer.
export default (config = {}) => ({
    endpoint: config.endpoint ?? '/api/organizers',
    organizers: [],
    loading: false,
    error: null,

    init() {
        // Session user dimuat async oleh store `user`; tunggu id tersedia lalu ambil data.
        this.$watch(() => this.$store.user.id, (id) => {
            if (id) {
                this.load();
            }
        });

        if (this.$store.user.id) {
            this.load();
        }
    },

    get selectOptions() {
        return this.organizers.map((organizer) => ({
            value: organizer.id,
            label: organizer.name,
            description: organizer.email ?? null,
        }));
    },

    async load() {
        this.loading = true;
        this.error = null;

        try {
            const params = { per_page: 100 };

            if (this.$store.user.role !== 'superadmin') {
                params.adminId = this.$store.user.id;
            }

            const response = await api.get(this.endpoint, { params });

            this.organizers = response.data.data ?? [];
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.loading = false;
        }
    },
});
