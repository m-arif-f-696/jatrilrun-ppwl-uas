import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';
import {
    CATEGORY_CHANGE_APPROVED,
    CATEGORY_CHANGE_PAYMENT_SUBMITTED,
    CATEGORY_CHANGE_REJECTED,
    CATEGORY_CHANGE_REQUESTED,
    CHECKED_IN,
    EDITED,
    PAYMENT_REJECTED,
    PAYMENT_SUBMITTED,
    PAYMENT_VERIFIED,
    REFUNDED,
    REFUND_APPROVED,
    REFUND_REJECTED,
    REFUND_REQUESTED,
    REGISTERED,
    REGISTRATION_EXPIRED,
    TICKET_ISSUED,
} from '../enums/RegistrationAction';

const actionMessages = {
    [REGISTERED]: 'mendaftarkan peserta',
    [PAYMENT_SUBMITTED]: 'mengirim pembayaran',
    [PAYMENT_VERIFIED]: 'memverifikasi pembayaran',
    [PAYMENT_REJECTED]: 'menolak pembayaran',
    [REGISTRATION_EXPIRED]: 'membuat registrasi kedaluwarsa',
    [EDITED]: 'mengubah data registrasi',
    [CATEGORY_CHANGE_REQUESTED]: 'mengajukan perubahan kategori',
    [CATEGORY_CHANGE_PAYMENT_SUBMITTED]: 'mengirim pembayaran perubahan kategori',
    [CATEGORY_CHANGE_APPROVED]: 'menyetujui perubahan kategori',
    [CATEGORY_CHANGE_REJECTED]: 'menolak perubahan kategori',
    [REFUND_REQUESTED]: 'mengajukan refund',
    [REFUND_APPROVED]: 'menyetujui refund',
    [REFUND_REJECTED]: 'menolak refund',
    [REFUNDED]: 'menyelesaikan refund',
    [TICKET_ISSUED]: 'menerbitkan tiket',
    [CHECKED_IN]: 'melakukan check-in',
};

const categoryChangeActions = [
    CATEGORY_CHANGE_REQUESTED,
    CATEGORY_CHANGE_PAYMENT_SUBMITTED,
    CATEGORY_CHANGE_APPROVED,
    CATEGORY_CHANGE_REJECTED,
];

const categoryName = (category) => category?.name ?? 'kategori tidak diketahui';

const categoryChangeMessage = (log) => {
    const from = categoryName(log.from_category);
    const to = categoryName(log.to_category);

    return `${actionMessages[log.action]} dari ${from} ke ${to}`;
};

export default (endpoint = '/api/registration-logs') => ({
    endpoint,
    items: [],
    hasMore: true,
    nextCursor: null,
    loading: false,
    error: null,

    init() {
        this.loadMore();
    },

    async loadMore() {
        if (this.loading || !this.hasMore) {
            return;
        }

        this.loading = true;
        this.error = null;

        try {
            const params = { per_page: 10 };
            if (this.nextCursor) {
                params.cursor = this.nextCursor;
            }

            const response = await api.get(this.endpoint, { params });
            const payload = response.data;
            console.log('Fetched registration logs:', payload);

            this.items = [...this.items, ...(payload.data ?? [])];
            this.hasMore = payload.has_more ?? false;
            this.nextCursor = payload.next_cursor ?? null;
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.loading = false;
        }
    },

    retry() {
        this.loadMore();
    },

    message(log) {
        if (categoryChangeActions.includes(log.action)) {
            return categoryChangeMessage(log);
        }

        return actionMessages[log.action] ?? 'memperbarui registrasi';
    },

    actor(log) {
        return log.runner_name ?? log.actor_name ?? 'Sistem';
    },

    formatDate(value) {
        if (!value) {
            return '-';
        }

        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(value));
    },
});