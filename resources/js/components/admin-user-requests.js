import api from '../lib/api';
import { uploadProof } from '../lib/transactions';
import { parseHttpError } from '../lib/http-error';
import { formatDateTime, formatRupiah, formatSignedRupiah } from '../lib/format';

const dash = '—';

const PER_PAGE = 10;
const SEARCH_DEBOUNCE_MS = 400;

const tabs = [
    { key: 'category', label: 'Pergantian kategori' },
    { key: 'refund', label: 'Refund' },
];

const tabConfig = {
    category: {
        endpoint: '/api/change-requests',
        updateEndpoint: '/api/change-requests',
        columns: ['Peserta', 'Event', 'Jenis', 'Perubahan', 'Selisih biaya'],
        gridTemplate: '1.2fr 1.3fr 0.9fr 1.3fr 1.1fr 1fr 0.9fr',
        empty: 'Tidak ada permintaan pergantian kategori yang menunggu tinjauan.',
    },
    refund: {
        endpoint: '/api/refund-requests',
        updateEndpoint: '/api/refund-requests',
        // Refund yang masih perlu ditangani: menunggu keputusan (PENDING) atau menunggu catatan transfer (APPROVED).
        statuses: 'PENDING,APPROVED',
        columns: ['Peserta', 'Event', 'Kategori', 'Estimasi refund'],
        gridTemplate: '1.3fr 1.4fr 0.9fr 1.2fr 1fr 0.9fr',
        empty: 'Tidak ada permintaan refund yang menunggu tindakan.',
    },
};

const typeLabels = {
    UPGRADE: 'Upgrade',
    DOWNGRADE: 'Downgrade',
};

const statusLabels = {
    PENDING: 'Menunggu',
    APPROVED: 'Disetujui',
    REJECTED: 'Ditolak',
    REFUNDED: 'Dikembalikan',
};

const statusClasses = {
    PENDING: 'bg-[#ECD99F] text-[#665015]',
    APPROVED: 'bg-success-bg/20 text-success-bg',
    REJECTED: 'bg-error-bg text-error-text',
    REFUNDED: 'bg-success-bg/20 text-success-bg',
};

const orDash = (value) => (value === null || value === undefined || value === '' ? dash : value);

// Daftar permintaan peserta (pergantian kategori & refund). Filter, pencarian, hitungan, dan paginasi dilakukan di server;
// atribut tampilan (nama peserta, event, kategori, dst.) sudah ikut di respons daftar.
export default () => ({
    tabs,
    tab: 'category',
    filters: { search: '', type: '' },
    items: [],
    meta: null,
    pendingCounts: { category: null, refund: null },
    page: 1,
    loading: false,
    error: null,
    requestId: 0,
    searchTimer: null,

    // Sidebar tinjau
    drawerOpen: false,
    activeId: null,
    actionLoading: false, // false | 'approve' | 'reject'
    confirmAction: null, // null | 'approve' | 'reject'
    rejectReason: '',
    refundAmount: '',
    amountError: '',
    proofFile: null,
    proofError: '',
    recordLoading: false,

    init() {
        const params = new URLSearchParams(window.location.search);

        if (tabConfig[params.get('tab')]) {
            this.tab = params.get('tab');
        }

        this.filters.search = params.get('search') ?? '';
        this.filters.type = params.get('type') ?? '';
        this.page = Math.max(Number(params.get('page')) || 1, 1);

        this.$watch('filters.search', () => {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.applyFilters(), SEARCH_DEBOUNCE_MS);
        });
        this.$watch('filters.type', () => this.applyFilters());

        window.addEventListener('popstate', () => {
            this.page = Math.max(Number(new URLSearchParams(window.location.search).get('page')) || 1, 1);
            this.load();
        });

        this.load();
        this.loadOtherCount();
    },

    // ---- tampilan ------------------------------------------------------------

    get columns() {
        return tabConfig[this.tab].columns;
    },

    get gridTemplate() {
        return tabConfig[this.tab].gridTemplate;
    },

    get emptyMessage() {
        return tabConfig[this.tab].empty;
    },

    get hasFilters() {
        return Boolean(this.filters.search.trim() || (this.tab === 'category' && this.filters.type));
    },

    get tabItems() {
        return tabs.map((t) => ({
            ...t,
            label: this.pendingCounts[t.key] === null ? t.label : `${t.label} (${this.pendingCounts[t.key]})`,
        }));
    },

    get pendingTotal() {
        return this.pendingCounts[this.tab] ?? this.meta?.total ?? 0;
    },

    get rows() {
        return this.items.map((item) => ({ item, id: item.id, cells: this.cells(item), status: this.statusOf(item) }));
    },

    statusOf(item) {
        return String(item.status ?? '').toUpperCase();
    },

    cells(item) {
        if (this.tab === 'category') {
            return [
                orDash(item.runner_name),
                orDash(item.event_name),
                typeLabels[String(item.type).toUpperCase()] ?? dash,
                `${orDash(item.from_category_name)} → ${orDash(item.to_category_name)}`,
                formatSignedRupiah(item.price_difference),
            ];
        }

        return [
            item.is_event_cancellation ? `${orDash(item.runner_name)} (event dibatalkan)` : orDash(item.runner_name),
            orDash(item.event_name),
            orDash(item.category_name),
            formatRupiah(item.refund_amount),
        ];
    },

    statusLabel(status) {
        const key = (status || '').toUpperCase();

        // Refund yang sudah disetujui tinggal menunggu admin mencatat bukti transfer.
        if (this.tab === 'refund' && key === 'APPROVED') return 'Menunggu transfer';

        return statusLabels[key] ?? status ?? dash;
    },

    statusClass(status) {
        return statusClasses[(status || '').toUpperCase()] ?? 'bg-surface-subtle text-ink-soft';
    },

    // ---- query & navigasi ----------------------------------------------------

    syncQuery(push = false) {
        const url = new URL(window.location.href);
        const values = {
            tab: this.tab === 'category' ? null : this.tab,
            search: this.filters.search.trim() || null,
            type: this.tab === 'category' ? this.filters.type || null : null,
            page: this.page > 1 ? this.page : null,
        };

        Object.entries(values).forEach(([name, value]) => {
            if (value) {
                url.searchParams.set(name, value);
            } else {
                url.searchParams.delete(name);
            }
        });

        window.history[push ? 'pushState' : 'replaceState']({}, '', url);
    },

    async applyFilters() {
        this.page = 1;
        this.syncQuery();
        await this.load();
    },

    async setPage(page) {
        this.page = Math.max(Number(page) || 1, 1);
        await this.load();
    },

    async setTab(key) {
        if (this.tab === key) return;

        this.tab = key;
        this.closeReview();
        this.page = 1;
        this.error = null;
        this.syncQuery(true);

        await this.load();
        this.loadOtherCount();
    },

    // ---- memuat daftar -------------------------------------------------------

    params(tab, extra = {}) {
        const params = { status: tabConfig[tab].statuses ?? 'PENDING', per_page: PER_PAGE, page: this.page, ...extra };

        if (this.filters.search.trim()) params.search = this.filters.search.trim();
        if (tab === 'category' && this.filters.type) params.type = this.filters.type;

        return params;
    },

    async load() {
        const currentRequestId = ++this.requestId;
        this.loading = true;
        this.error = null;

        try {
            const { data } = await api.get(tabConfig[this.tab].endpoint, { params: this.params(this.tab) });

            if (currentRequestId !== this.requestId) return;

            this.items = data.data ?? [];
            this.meta = data.meta ?? null;
            this.pendingCounts[this.tab] = this.queueCount(data);

            // Halaman melebihi jumlah halaman (mis. setelah item selesai ditinjau): mundur ke halaman terakhir.
            if (!this.items.length && this.meta && this.page > this.meta.last_page && this.meta.last_page >= 1) {
                this.page = this.meta.last_page;
                this.syncQuery();

                return this.load();
            }
        } catch (error) {
            if (currentRequestId === this.requestId) {
                this.error = parseHttpError(error).message;
            }
        } finally {
            if (currentRequestId === this.requestId) {
                this.loading = false;
            }
        }
    },

    // Hitungan antrean tab lain untuk label tab (request ringan: satu item per halaman).
    async loadOtherCount() {
        const other = this.tab === 'category' ? 'refund' : 'category';

        try {
            const { data } = await api.get(tabConfig[other].endpoint, {
                params: { status: tabConfig[other].statuses ?? 'PENDING', per_page: 1, page: 1 },
            });

            this.pendingCounts[other] = this.queueCount(data, other);
        } catch {
            // Label tab lain tanpa angka.
        }
    },

    // Jumlah antrean: menunggu keputusan, ditambah (khusus refund) yang menunggu catatan transfer.
    queueCount(data, tab = this.tab) {
        const counts = data.counts ?? {};
        const base = counts.pending ?? data.meta?.total ?? 0;

        return tab === 'refund' ? base + (counts.approved ?? 0) : base;
    },

    retry() {
        this.load();
    },

    // ---- sidebar tinjau ------------------------------------------------------

    get activeItem() {
        return this.items.find((item) => item.id === this.activeId) ?? null;
    },

    get isPending() {
        return this.activeItem !== null && this.statusOf(this.activeItem) === 'PENDING';
    },

    get detail() {
        const item = this.activeItem;

        if (!item) return null;

        return this.tab === 'category' ? this.categoryDetail(item) : this.refundDetail(item);
    },

    categoryDetail(item) {
        const type = typeLabels[String(item.type).toUpperCase()] ?? 'Perubahan';
        const rows = [
            { label: 'Kategori awal', value: `${orDash(item.from_category_name)} · ${formatRupiah(item.from_category_price)}` },
            { label: 'Kategori tujuan', value: `${orDash(item.to_category_name)} · ${formatRupiah(item.to_category_price)}` },
            { label: 'Selisih biaya', value: formatSignedRupiah(item.price_difference) },
            { label: 'Email', value: orDash(item.runner_email) },
            { label: 'No. HP', value: orDash(item.runner_phone_number) },
            { label: 'Alasan', value: orDash(item.reason), wide: true },
            { label: 'Diajukan', value: formatDateTime(item.created_at), wide: true },
        ];

        if (this.statusOf(item) === 'PENDING' && item.target_slot_reserved_until) {
            rows.push({ label: 'Slot kategori tujuan dicadangkan hingga', value: formatDateTime(item.target_slot_reserved_until), wide: true });
        }

        if (item.reviewed_at) {
            rows.push({ label: 'Direview pada', value: formatDateTime(item.reviewed_at), wide: true });
        }

        return {
            name: orDash(item.runner_name),
            event: orDash(item.event_name),
            status: this.statusOf(item),
            heading: `${type} ${orDash(item.from_category_name)} → ${orDash(item.to_category_name)}`,
            rows,
        };
    },

    refundDetail(item) {
        const percentage = Number(item.refund_percentage);
        const termsLabel = item.refund_terms && !Number.isNaN(new Date(item.refund_terms).getTime())
            ? `Batas ${formatDateTime(item.refund_terms)}`
            : item.refund_terms;
        const policy = [percentage > 0 ? `${percentage}%` : null, termsLabel].filter(Boolean).join(' · ');
        const account = [item.provider, item.no_rekening, item.account_holder_name].filter(Boolean).join(' · ');

        const rows = [
            {
                label: 'Jenis refund',
                value: item.category_change_request_id
                    ? 'Downgrade kategori'
                    : (item.is_event_cancellation ? 'Event dibatalkan (refund 100%)' : 'Pengajuan peserta'),
            },
            { label: 'Pembayaran awal', value: formatRupiah(item.paid_amount) },
            { label: 'Kebijakan', value: orDash(policy) },
            { label: this.isRefundEditable ? 'Nominal refund (dapat disesuaikan)' : 'Nominal refund', value: formatRupiah(item.refund_amount) },
            { label: 'Rekening tujuan', value: account || 'Belum diisi peserta', wide: true },
            { label: 'Email', value: orDash(item.runner_email) },
            { label: 'Alasan', value: orDash(item.reason), wide: true },
            { label: 'Diajukan', value: formatDateTime(item.requested_at ?? item.created_at), wide: true },
        ];

        if (item.rejection_reason) {
            rows.push({ label: 'Alasan penolakan', value: item.rejection_reason, wide: true });
        }

        if (item.reviewed_at) {
            rows.push({ label: 'Direview pada', value: formatDateTime(item.reviewed_at), wide: true });
        }

        return {
            name: orDash(item.runner_name),
            event: orDash(item.event_name),
            status: this.statusOf(item),
            heading: `Refund kategori ${orDash(item.category_name)}`,
            rows,
        };
    },

    openReview(item) {
        this.activeId = item.id;
        this.drawerOpen = true;
        this.amountError = '';
        this.proofFile = null;
        this.proofError = '';
        // Nominal refund diisi dulu dengan hasil kebijakan event; admin bisa menyesuaikannya.
        this.refundAmount = this.tab === 'refund' ? String(Math.round(Number(item.refund_amount) || 0)) : '';
    },

    closeReview() {
        this.drawerOpen = false;
        this.activeId = null;
        this.confirmAction = null;
        this.rejectReason = '';
        this.refundAmount = '';
        this.amountError = '';
        this.proofFile = null;
        this.proofError = '';
    },

    // ---- catat transfer refund (status APPROVED → REFUNDED) -------------------

    get isRefundTransferable() {
        return this.tab === 'refund' && this.activeItem !== null && this.statusOf(this.activeItem) === 'APPROVED';
    },

    get isZeroRefund() {
        return Number(this.activeItem?.refund_amount ?? 0) <= 0;
    },

    // Rekening peserta harus lengkap sebelum transfer dicatat (kecuali refund Rp 0).
    get isAccountMissing() {
        const item = this.activeItem;

        if (!item || this.isZeroRefund) return false;

        return !item.provider || !item.no_rekening
            || ((item.is_event_cancellation || item.category_change_request_id) && !item.account_holder_name);
    },

    pickProof(file) {
        this.proofError = '';
        if (!file) return;

        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            this.proofFile = null;
            this.proofError = 'Format bukti harus JPG atau PNG.';

            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            this.proofFile = null;
            this.proofError = 'Ukuran bukti maksimal 5 MB.';

            return;
        }

        this.proofFile = file;
    },

    async recordTransfer() {
        const item = this.activeItem;

        if (!item || this.recordLoading) return;
        if (this.isAccountMissing) {
            this.proofError = 'Rekening peserta belum lengkap. Minta peserta melengkapinya terlebih dahulu.';

            return;
        }
        if (!this.isZeroRefund && !this.proofFile) {
            this.proofError = 'Pilih bukti transfer refund terlebih dahulu.';

            return;
        }

        this.recordLoading = true;
        this.proofError = '';

        try {
            const payload = { status: 'REFUNDED' };

            if (this.proofFile) {
                const proofPath = await uploadProof(this.proofFile);
                if (!proofPath) throw new Error('Upload gagal');
                payload.proof_path = proofPath;
            }

            await api.patch(`${tabConfig.refund.updateEndpoint}/${item.id}`, payload);

            this.proofFile = null;
            await this.load();
            this.loadOtherCount();
            this.closeReview();
        } catch (error) {
            const { errors, message } = parseHttpError(error);

            this.proofError = errors?.proof_path || message || 'Gagal mencatat transfer refund.';
        } finally {
            this.recordLoading = false;
        }
    },

    // ---- nominal refund ------------------------------------------------------

    get isRefundEditable() {
        return this.tab === 'refund' && this.isPending;
    },

    get refundAmountValue() {
        const digits = String(this.refundAmount ?? '').replace(/\D/g, '');

        return digits === '' ? 0 : Number(digits);
    },

    get refundAmountPreview() {
        return String(this.refundAmount ?? '').trim() !== '' ? formatRupiah(this.refundAmountValue) : dash;
    },

    get policyAmountText() {
        const item = this.activeItem;

        return item ? formatRupiah(item.refund_amount) : dash;
    },

    get isAmountCustomized() {
        const item = this.activeItem;

        return Boolean(item) && this.refundAmountValue !== Math.round(Number(item.refund_amount) || 0);
    },

    useDefaultAmount() {
        this.refundAmount = String(Math.round(Number(this.activeItem?.refund_amount) || 0));
        this.amountError = '';
    },

    // Kembalikan pesan error jika nominal tidak valid (kosong atau melebihi total pembayaran peserta).
    validateAmount() {
        const item = this.activeItem;
        const amount = this.refundAmountValue;
        const paid = Number(item?.paid_amount);

        if (amount < 0) return 'Nominal refund tidak boleh negatif.';
        if (Number.isFinite(paid) && paid > 0 && amount > paid) return `Nominal refund tidak boleh melebihi total pembayaran (${formatRupiah(paid)}).`;

        return '';
    },

    // Buka modal konfirmasi sebelum menyetujui / menolak ('approve' | 'reject').
    openConfirm(action) {
        if (!this.activeItem || this.actionLoading) return;

        if (action === 'approve' && this.isRefundEditable) {
            this.amountError = this.validateAmount();

            if (this.amountError) return;
        }

        this.rejectReason = '';
        this.confirmAction = action;
    },

    reviewPayload(action) {
        if (action === 'approve') {
            return this.tab === 'refund'
                ? { status: 'APPROVED', refund_amount: this.refundAmountValue }
                : { status: 'APPROVED' };
        }

        const reason = this.rejectReason.trim();

        return this.tab === 'category'
            ? { status: 'REJECTED', reason }
            : { status: 'REJECTED', rejection_reason: reason };
    },

    async submitReview(action) {
        const item = this.activeItem;

        if (!item || this.actionLoading) return;

        this.actionLoading = action;

        try {
            await api.patch(`${tabConfig[this.tab].updateEndpoint}/${item.id}`, this.reviewPayload(action));

            this.confirmAction = null;
            this.rejectReason = '';

            await this.load();
            this.openNext(item.id);
        } catch (error) {
            const { errors, message } = parseHttpError(error);

            alert(message || Object.values(errors).join(' ') || 'Gagal memproses permintaan.');
        } finally {
            this.actionLoading = false;
        }
    },

    approveCurrent() {
        return this.submitReview('approve');
    },

    rejectCurrent() {
        return this.submitReview('reject');
    },

    // Setelah keputusan, buka permintaan berikutnya yang masih menunggu di halaman ini (atau tutup sidebar).
    openNext(finishedId) {
        const next = this.items.find((item) => item.id !== finishedId && this.statusOf(item) === 'PENDING');

        if (next) {
            this.openReview(next);
        } else {
            this.closeReview();
        }
    },
});
