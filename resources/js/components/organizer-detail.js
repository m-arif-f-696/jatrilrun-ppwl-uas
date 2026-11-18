import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const formatDate = (value) => {
    if (!value) return null;
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
};

export default (id) => ({
    id,
    organizer: null,
    loading: false,
    error: null,

    init() {
        this.load();
    },

    // ===== Data organizer (edit) =====
    profileForm: { name: '', email: '', phone_number: '', description: '' },
    profileLoaded: false,
    profileErrors: {},
    profileSaving: false,
    profileSaved: false,
    logoFile: null,
    logoPreview: '',

    pickLogo(file) {
        this.profileErrors = { ...this.profileErrors, logo: undefined };
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/svg+xml'].includes(file.type)) {
            this.profileErrors = { ...this.profileErrors, logo: 'Logo harus berformat JPG, PNG, atau SVG.' };
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            this.profileErrors = { ...this.profileErrors, logo: 'Ukuran logo maksimal 2 MB.' };
            return;
        }

        this.logoFile = file;
        this.logoPreview = URL.createObjectURL(file);
    },

    async saveProfile() {
        const { name, email, phone_number, description } = this.profileForm;
        const errors = {};

        if (!name.trim()) errors.name = 'Nama wajib diisi.';
        if (!email.trim()) errors.email = 'Email wajib diisi.';
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) errors.email = 'Format email tidak valid.';
        if (!phone_number.trim()) errors.phone_number = 'Nomor telepon wajib diisi.';
        else if (phone_number.trim().length > 15) errors.phone_number = 'Nomor telepon maksimal 15 karakter.';
        if (!description.trim()) errors.description = 'Deskripsi wajib diisi.';
        if (this.profileErrors.logo) errors.logo = this.profileErrors.logo;

        this.profileErrors = errors;
        this.profileSaved = false;
        if (Object.keys(errors).length) return;

        this.profileSaving = true;

        try {
            // Multipart tidak terbaca pada PATCH di PHP: kirim POST dengan _method=PATCH.
            const body = new FormData();
            body.append('_method', 'PATCH');
            body.append('name', name.trim());
            body.append('email', email.trim());
            body.append('phone_number', phone_number.trim());
            body.append('description', description.trim());
            if (this.logoFile) body.append('logo', this.logoFile);

            const response = await api.post(`/api/organizers/${this.id}`, body);

            this.organizer = { ...this.organizer, ...(response.data.data ?? {}) };
            this.logoFile = null;
            this.logoPreview = '';
            this.profileSaved = true;
        } catch (error) {
            const parsed = parseHttpError(error);
            this.profileErrors = {
                ...Object.fromEntries(Object.entries(parsed.errors ?? {}).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])),
                form: parsed.message,
            };
        } finally {
            this.profileSaving = false;
        }
    },

    async load() {
        this.loading = true;
        this.error = null;

        try {
            const response = await api.get(`/api/organizers/${this.id}`);
            this.organizer = response.data.data ?? null;

            // Isi form edit hanya saat pertama dimuat agar isian yang sedang diketik tidak tertimpa.
            if (!this.profileLoaded && this.organizer) {
                this.profileForm = {
                    name: this.organizer.name ?? '',
                    email: this.organizer.email ?? '',
                    phone_number: this.organizer.phone_number ?? '',
                    description: this.organizer.description ?? '',
                };
                this.profileLoaded = true;
            }
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.loading = false;
        }
    },

    get admins() {
        return this.organizer?.admins ?? [];
    },

    get events() {
        return this.organizer?.events ?? [];
    },

    // "12–15 Oktober 2026 · Bali"
    eventMeta(event) {
        const start = formatDate(event.start_date);
        const end = formatDate(event.end_date);
        const locale = 'id-ID';
        let range = '';

        if (start && end && start.toDateString() !== end.toDateString()) {
            const sameMonth = start.getMonth() === end.getMonth() && start.getFullYear() === end.getFullYear();
            range = sameMonth
                ? `${start.getDate()}–${end.toLocaleDateString(locale, { day: 'numeric', month: 'long', year: 'numeric' })}`
                : `${start.toLocaleDateString(locale, { day: 'numeric', month: 'long', year: 'numeric' })} – ${end.toLocaleDateString(locale, { day: 'numeric', month: 'long', year: 'numeric' })}`;
        } else if (start) {
            range = start.toLocaleDateString(locale, { day: 'numeric', month: 'long', year: 'numeric' });
        }

        return [range, event.start_location].filter(Boolean).join(' · ') || '—';
    },
});
