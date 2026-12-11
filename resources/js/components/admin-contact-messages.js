import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

export default (config = {}) => ({
    messages: config.messages ?? [],
    unreadCount: config.unreadCount ?? 0,
    readUrlTemplate: config.readUrlTemplate,
    selectedMessage: null,
    detailOpen: false,
    markingRead: false,
    error: null,

    async openDetail(messageId) {
        const message = this.messages.find((item) => item.id === messageId);

        if (!message) {
            this.error = 'Pesan tidak ditemukan di halaman ini.';

            return;
        }

        this.selectedMessage = message;
        this.detailOpen = true;
        this.error = null;

        if (message.read_at) {
            return;
        }

        this.markingRead = true;

        try {
            const readUrl = this.readUrlTemplate.replace('__CONTACT_MESSAGE_ID__', encodeURIComponent(message.id));
            const { data } = await api.post(readUrl);

            if (
                data?.data?.id !== message.id
                || typeof data.data.read_at !== 'string'
                || typeof data.unread_count !== 'number'
            ) {
                throw new Error('Respons status baca tidak valid.');
            }

            message.read_at = data.data.read_at;
            this.unreadCount = data.unread_count;
        } catch (error) {
            this.error = parseHttpError(error).message;
        } finally {
            this.markingRead = false;
        }
    },

    isRead(messageId) {
        return Boolean(this.messages.find((message) => message.id === messageId)?.read_at);
    },

    closeDetail() {
        this.detailOpen = false;
        this.selectedMessage = null;
        this.error = null;
    },
});
