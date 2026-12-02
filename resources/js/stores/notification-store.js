// Notifikasi runner: GET /api/notifications dan PATCH /api/notifications/{id}/read.
// Store ini TIDAK memuat data otomatis; navbar runner memanggil $store.notifications.load().
import api from '../lib/api';

const dateFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

export function initNotificationStore(Alpine) {
    Alpine.store('notifications', {
        items: [],
        unread: 0,
        loading: false,
        error: '',
        hasMore: false,
        nextCursor: null,

        async load() {
            if (this.loading) return;
            this.loading = true;
            this.error = '';

            try {
                const { data } = await api.get('/api/notifications', { params: { per_page: 10 } });
                this.items = data?.data ?? [];
                this.hasMore = data?.has_more ?? false;
                this.nextCursor = data?.next_cursor ?? null;
                this.unread = data?.unread_count ?? this.items.filter((n) => !n.read_at).length;
            } catch (e) {
                // 401 = belum login (layout runner sudah mengurus redirect lewat session).
                if (e.response?.status !== 401) this.error = 'Gagal memuat notifikasi.';
            } finally {
                this.loading = false;
            }
        },

        async loadMore() {
            if (this.loading || !this.hasMore || !this.nextCursor) return;
            this.loading = true;
            this.error = '';

            try {
                const { data } = await api.get('/api/notifications', { params: { per_page: 10, cursor: this.nextCursor } });
                this.items = [...this.items, ...(data?.data ?? [])];
                this.hasMore = data?.has_more ?? false;
                this.nextCursor = data?.next_cursor ?? null;
                this.unread = data?.unread_count ?? this.unread;
            } catch (e) {
                // 401 = belum login (layout runner sudah mengurus redirect lewat session).
                if (e.response?.status !== 401) this.error = 'Gagal memuat notifikasi.';
            } finally {
                this.loading = false;
            }
        },

        async markRead(n) {
            if (n.read_at) return;

            try {
                const { data } = await api.patch(`/api/notifications/${encodeURIComponent(n.id)}/read`);
                n.read_at = data?.data?.read_at ?? new Date().toISOString();
                this.unread = Math.max(0, this.unread - 1);
            } catch {
                this.error = 'Gagal menandai notifikasi sebagai dibaca.';
            }
        },

        timeText(iso) {
            return iso ? dateFormat.format(new Date(iso)) : '';
        },
    });
}
