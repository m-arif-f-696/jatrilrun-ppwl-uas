import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

export default (detailBaseUrl) => ({
    form: { name: '', email: '', phone_number: '', description: '' },
    logoFile: null,
    logoPreview: '',
    errors: {},
    isSubmitting: false,

    pickLogo(file) {
        this.errors = { ...this.errors, logo: undefined };
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/svg+xml'].includes(file.type)) {
            this.errors = { ...this.errors, logo: 'Logo harus berformat JPG, PNG, atau SVG.' };
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            this.errors = { ...this.errors, logo: 'Ukuran logo maksimal 2 MB.' };
            return;
        }

        this.logoFile = file;
        this.logoPreview = URL.createObjectURL(file);
    },

    validate() {
        const errors = {};
        const { name, email, phone_number, description } = this.form;

        if (!name.trim()) errors.name = 'Nama wajib diisi.';
        if (!email.trim()) errors.email = 'Email wajib diisi.';
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) errors.email = 'Format email tidak valid.';
        if (!phone_number.trim()) errors.phone_number = 'Nomor telepon wajib diisi.';
        else if (phone_number.trim().length > 15) errors.phone_number = 'Nomor telepon maksimal 15 karakter.';
        if (!description.trim()) errors.description = 'Deskripsi wajib diisi.';
        if (this.errors.logo) errors.logo = this.errors.logo;

        this.errors = errors;
        return Object.keys(errors).length === 0;
    },

    async submit() {
        if (!this.validate()) return;

        this.isSubmitting = true;

        try {
            const body = new FormData();
            body.append('name', this.form.name.trim());
            body.append('email', this.form.email.trim());
            body.append('phone_number', this.form.phone_number.trim());
            body.append('description', this.form.description.trim());
            if (this.logoFile) body.append('logo', this.logoFile);

            const response = await api.post('/api/organizers', body);

            window.location.href = `${detailBaseUrl}/${response.data.data.id}`;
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
