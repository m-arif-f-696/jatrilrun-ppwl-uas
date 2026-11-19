// For session user data – Global Alpine store
import api from '../lib/api';   // ← use the configured Axios instance

export function initUserStore(Alpine) {
    Alpine.store('user', {
        id: '',
        name: '',
        role: '',
        isOrganizer: false,
        profileStatus: false,
        avatar: '',                     // ← needed by admin/runner navbars
        // ---- computed properties -------------------------------------------------
        get firstName() {
            return this.name.split(' ')[0] || '';
        },
        get initials() {
            return this.name
                .split(' ')
                .filter(Boolean)
                .slice(0, 2)
                .map(w => w[0].toUpperCase())
                .join('');
        },

        

        // ---- load session from backend -----------------------------------------
        async load() {
            try {
                // ← use the `api` instance (not window.axios)
                const { data } = await api.get('/api/auth/session');

                // Backend may wrap the user data in different structures.
                const u = data.data;
                console.log('User data:', u);
                this.id = u.id ?? '';
                this.name = u.name ?? u.full_name ?? '';
                this.role = u.role ?? '';
                this.isOrganizer = u.is_organizer_admin ?? false;
                this.profileStatus = u.profile_status ?? false;
                this.avatar = u.avatar ?? '';
            } catch (e) {
                // Show the error in the console for debugging.
                console.error('Gagal mengambil session user:', e);

                // If the request returned 401 (unauthenticated), just keep the store empty.
                if (e.response?.status === 401) {
                    return;
                }
                // Fallback to static data that might be injected via RunnerData.
                this.name = window.RunnerData?.profile?.name ?? '';
                this.role = window.RunnerData?.profile?.role ?? '';
            }
        },
    });

    // Automatically fetch the session once the store is registered.
    Alpine.store('user').load();
}
