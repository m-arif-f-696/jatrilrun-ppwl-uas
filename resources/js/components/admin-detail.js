import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const permissionLabels = {
    LEADER: 'Leader',
    EDIT: 'Edit',
    VIEW: 'View',
};

const permissionOptions = {
    VIEW: 'View',
    EDIT: 'Edit',
    LEADER: 'Leader',
};

export default (id) => ({
    id,
    user: null,
    events: [],
    organizers: [],
    loading: false,
    error: null,

    permissionOptions,
    eventOptions: [],
    eventSearch: '',
    eventSearchTimer: null,
    eventDropdownOpen: false,
    eventLoading: false,
    eventRequestId: 0,

    modalOpen: false,
    modalMode: 'add', // add | edit
    form: { event_id: '', event_name: '', permission: '' },
    formError: null,
    saving: false,

    deleteTarget: null,
    deleting: false,

    init() {
        this.load();
    },

    // ===== Data admin (name, email, password opsional) =====
    profileForm: { name: '', email: '', password: '' },
    profileLoaded: false,
    profileErrors: {},
    profileSaving: false,
    profileSaved: false,

    async saveProfile() {
        const { name, email, password } = this.profileForm;
        const errors = {};

        if (!name.trim()) errors.name = 'Nama wajib diisi.';
        if (!email.trim()) errors.email = 'Email wajib diisi.';
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) errors.email = 'Format email tidak valid.';
        if (password && password.length < 8) errors.password = 'Password minimal 8 karakter.';

        this.profileErrors = errors;
        this.profileSaved = false;
        if (Object.keys(errors).length) return;

        this.profileSaving = true;

        try {
            const payload = { name: name.trim(), email: email.trim() };
            if (password) payload.password = password;

            const response = await api.patch(`/api/admin/${this.id}`, payload);

            this.user = response.data.data ?? this.user;
            this.profileForm.password = '';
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

    permissionLabel(permission) {
        return permissionLabels[String(permission ?? '').toUpperCase()] ?? permission ?? '—';
    },

    async load() {
        this.loading = true;
        this.error = null;

        try {
            const response = await api.get(`/api/admin/${this.id}`);
            const data = response.data.data ?? {};

            this.user = data.user ?? null;
            this.events = data.events ?? [];
            this.organizers = data.organizers ?? [];

            // Jangan timpa isian yang sedang diedit; isi hanya saat pertama kali dimuat.
            if (!this.profileLoaded && this.user) {
                this.profileForm = { name: this.user.name ?? '', email: this.user.email ?? '', password: '' };
                this.profileLoaded = true;
            }
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.loading = false;
        }
    },

    // Hanya id & nama event yang belum dikelola admin ini (difilter di server).
    async loadEventOptions(search = '') {
        const requestId = ++this.eventRequestId;
        this.eventLoading = true;

        try {
            const params = { per_page: 20 };
            if (search) params.search = search;

            const response = await api.get(`/api/admin/${this.id}/available-events`, { params });
            if (requestId !== this.eventRequestId) return;

            this.eventOptions = response.data.data ?? [];
        } catch (error) {
            if (requestId === this.eventRequestId) {
                this.formError = parseHttpError(error).message;
            }
        } finally {
            if (requestId === this.eventRequestId) {
                this.eventLoading = false;
            }
        }
    },

    searchEvents() {
        clearTimeout(this.eventSearchTimer);
        this.eventSearchTimer = setTimeout(() => this.loadEventOptions(this.eventSearch.trim()), 300);
    },

    selectEvent(event) {
        this.form.event_id = event.id;
        this.form.event_name = event.name;
        this.eventDropdownOpen = false;
        this.eventSearch = '';
    },

    async openAdd() {
        this.modalMode = 'add';
        this.form = { event_id: '', event_name: '', permission: 'VIEW' };
        this.formError = null;
        this.eventSearch = '';
        this.eventDropdownOpen = false;
        this.modalOpen = true;
        await this.loadEventOptions();
    },

    openEdit(event) {
        this.modalMode = 'edit';
        this.form = {
            event_id: event.id,
            event_name: event.name,
            permission: String(event.permission ?? 'VIEW').toUpperCase(),
        };
        this.formError = null;
        this.modalOpen = true;
    },

    closeModal() {
        if (this.saving) return;
        this.modalOpen = false;
    },

    closeModals() {
        this.closeModal();
        this.closeOrganizerModal();
    },

    async save() {
        if (!this.form.event_id || !this.form.permission) {
            this.formError = 'Event dan permission wajib diisi.';
            return;
        }

        this.saving = true;
        this.formError = null;

        try {
            if (this.modalMode === 'add') {
                await api.post(`/api/events/${this.form.event_id}/admins`, {
                    admin_id: this.id,
                    permission: this.form.permission,
                });
            } else {
                await api.patch(`/api/events/${this.form.event_id}/admins/${this.id}`, {
                    permission: this.form.permission,
                });
            }

            this.modalOpen = false;
            await this.load();
        } catch (error) {
            this.formError = parseHttpError(error).message;
        } finally {
            this.saving = false;
        }
    },

    // ===== Organizer =====
    organizerOptions: [],
    organizerSearch: '',
    organizerSearchTimer: null,
    organizerDropdownOpen: false,
    organizerLoading: false,
    organizerRequestId: 0,

    organizerModalOpen: false,
    organizerModalMode: 'add', // add | edit
    organizerForm: { organizer_id: '', organizer_name: '', position: '' },
    organizerFormError: null,
    organizerSaving: false,

    deleteOrganizerTarget: null,
    deletingOrganizer: false,

    async loadOrganizerOptions(search = '') {
        const requestId = ++this.organizerRequestId;
        this.organizerLoading = true;

        try {
            const params = { per_page: 20 };
            if (search) params.search = search;

            const response = await api.get(`/api/admin/${this.id}/available-organizers`, { params });
            if (requestId !== this.organizerRequestId) return;

            this.organizerOptions = response.data.data ?? [];
        } catch (error) {
            if (requestId === this.organizerRequestId) {
                this.organizerFormError = parseHttpError(error).message;
            }
        } finally {
            if (requestId === this.organizerRequestId) {
                this.organizerLoading = false;
            }
        }
    },

    searchOrganizers() {
        clearTimeout(this.organizerSearchTimer);
        this.organizerSearchTimer = setTimeout(() => this.loadOrganizerOptions(this.organizerSearch.trim()), 300);
    },

    selectOrganizer(organizer) {
        this.organizerForm.organizer_id = organizer.id;
        this.organizerForm.organizer_name = organizer.name;
        this.organizerDropdownOpen = false;
        this.organizerSearch = '';
    },

    async openAddOrganizer() {
        this.organizerModalMode = 'add';
        this.organizerForm = { organizer_id: '', organizer_name: '', position: 'staff' };
        this.organizerFormError = null;
        this.organizerSearch = '';
        this.organizerDropdownOpen = false;
        this.organizerModalOpen = true;
        await this.loadOrganizerOptions();
    },

    openEditOrganizer(organizer) {
        this.organizerModalMode = 'edit';
        this.organizerForm = {
            organizer_id: organizer.id,
            organizer_name: organizer.name,
            position: organizer.position ?? '',
        };
        this.organizerFormError = null;
        this.organizerModalOpen = true;
    },

    closeOrganizerModal() {
        if (this.organizerSaving) return;
        this.organizerModalOpen = false;
    },

    async saveOrganizer() {
        const position = String(this.organizerForm.position ?? '').trim();

        if (!this.organizerForm.organizer_id || !position) {
            this.organizerFormError = 'Organizer dan jabatan wajib diisi.';
            return;
        }

        this.organizerSaving = true;
        this.organizerFormError = null;

        try {
            if (this.organizerModalMode === 'add') {
                await api.post(`/api/organizers/${this.organizerForm.organizer_id}/admins`, {
                    organizer_id: this.organizerForm.organizer_id,
                    admin_id: this.id,
                    position,
                });
            } else {
                await api.patch(`/api/organizers/${this.organizerForm.organizer_id}/admins/${this.id}`, { position });
            }

            this.organizerModalOpen = false;
            await this.load();
        } catch (error) {
            this.organizerFormError = parseHttpError(error).message;
        } finally {
            this.organizerSaving = false;
        }
    },

    confirmDeleteOrganizer(organizer) {
        this.deleteOrganizerTarget = organizer;
    },

    async deleteCurrentOrganizer() {
        if (!this.deleteOrganizerTarget) return;

        this.deletingOrganizer = true;

        try {
            await api.delete(`/api/organizers/${this.deleteOrganizerTarget.id}/admins/${this.id}`);
            this.deleteOrganizerTarget = null;
            await this.load();
        } catch (error) {
            this.error = parseHttpError(error).message;
            this.deleteOrganizerTarget = null;
        } finally {
            this.deletingOrganizer = false;
        }
    },

    confirmDelete(event) {
        this.deleteTarget = event;
    },

    async deleteCurrent() {
        if (!this.deleteTarget) return;

        this.deleting = true;

        try {
            await api.delete(`/api/events/${this.deleteTarget.id}/admins/${this.id}`);
            this.deleteTarget = null;
            await this.load();
        } catch (error) {
            this.error = parseHttpError(error).message;
            this.deleteTarget = null;
        } finally {
            this.deleting = false;
        }
    },
});
