// DUMMY DATA runner (khusus frontend).
// Ganti dengan response API setelah endpoint registrasi runner tersedia.
const registrations = [
    {
        id: 1,
        event: 'Bali Trail Run 2026',
        slug: 'bali-trail-run-2026',
        category: '30K',
        category_slug: '30k',
        date: '12 Oktober 2026',
        location: 'Bali',
        start: '05.00 WITA',
        status: 'verified',
        participant: 'Ahmad Ahsin',
        bib: 'A1023',
        total: 'Rp450.000',
        distance: '30 km',
        elevation: '1.450 m',
        cot: '8 jam',
        gear: 'hydration vest, peluit, dan headlamp',
        racepack: '11 Oktober · 10.00–18.00 WITA',
    },
    {
        id: 2,
        event: 'Merapi Run 2026',
        category: '10K',
        date: '24 November 2026',
        location: 'Sleman',
        status: 'in_progress',
        participant: 'Ahmad Ahsin',
        total: 'Rp300.000', // sesuai Figma 'Lanjutkan registrasi'
    },
];

// DUMMY registrasi Bali 50K (Figma: confirm-50 → payment-50 → waiting-50 / bank-50).
// Sengaja di luar `registrations` agar tidak muncul di daftar My Events, Overview, Refund, dan Ganti Kategori.
// Bisa dibuka lewat /runner/events/3/confirm. Hapus setelah alur registrasi tersambung ke API.
const flowOnly = [
    {
        id: 3,
        event: 'Bali Trail Run 2026',
        slug: 'bali-trail-run-2026',
        category: '50K',
        category_slug: '50k',
        date: '12 Oktober 2026',
        location: 'Bali',
        status: 'in_progress',
        participant: 'Ahmad Ahsin',
        total: 'Rp750.000',
    },
];

// DUMMY profil peserta (sesuai Figma). Ganti dengan data profil dari API.
const profile = {
    name: 'Ahmad Ahsin',
    birth_date: '12 Agustus 2004',
    email: 'ahmad@email.com',
    gender: 'Laki-laki',
    phone: '0812 •••• ••••',
    nik: '3273 •••• •••• ••••',
    blood_type: 'O',
    emergency_name: 'Dewi',
    emergency_relation: 'Orang tua',
    emergency_phone: '0813 •••• ••••',
};

// DUMMY katalog kategori & harga (sesuai Figma Bali). Ganti dengan data API.
const catalog = {
    'bali-trail-run-2026': [
        { code: '30K', price: 450000 },
        { code: '50K', price: 750000 },
    ],
};

const RunnerData = {
    registrations,
    profile,
    find(id) {
        return [...registrations, ...flowOnly].find((r) => String(r.id) === String(id)) ?? null;
    },
    verified() {
        return registrations.filter((r) => r.status === 'verified');
    },
    categories(r) {
        return catalog[r.slug] ?? [];
    },
    // SIMULASI status "menunggu verifikasi" tanpa backend (localStorage, bertahan setelah tab ditutup
    // agar halaman pembayaran tidak terbuka lagi setelah bukti dikirim). Ganti dengan status dari API.
    isWaiting(id) {
        try { return JSON.parse(localStorage.getItem('jr_waiting') || '[]').includes(String(id)); } catch { return false; }
    },
    markWaiting(id) {
        try {
            const ids = new Set(JSON.parse(localStorage.getItem('jr_waiting') || '[]'));
            ids.add(String(id));
            localStorage.setItem('jr_waiting', JSON.stringify([...ids]));
        } catch { /* storage tidak tersedia */ }
    },
    rupiah(n) {
        return 'Rp' + Number(n).toLocaleString('id-ID');
    },
    total(r) {
        return r.total ?? 'Belum tersedia';
    },
};

// Dipakai oleh halaman Blade (x-data Alpine) lewat window.RunnerData.
window.RunnerData = RunnerData;

export default RunnerData;