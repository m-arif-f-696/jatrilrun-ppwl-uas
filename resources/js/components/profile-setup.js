import api from '../lib/api';
import { parseHttpError } from '../lib/http-error';

const STEPS = [
    {
        title: 'Lengkapi profil runner.',
        subtitle: 'Data dasar',
        action: 'Lanjut: kontak & identitas',
        fields: ['name', 'date_of_birth', 'gender'],
    },
    {
        title: 'Kontak & identitas',
        subtitle: 'Data yang dapat dihubungi',
        action: 'Lanjut: kontak darurat',
        fields: ['no_telp', 'id_card', 'blood_type'],
    },
    {
        title: 'Kontak darurat',
        subtitle: 'Untuk keselamatan saat event',
        action: 'Simpan & lanjutkan registrasi',
        fields: ['contact_name', 'relationship', 'phone_number'],
    },
];

// Nama field error dari backend -> nama field di form ini.
const FIELD_MAP = {
    phone_number: 'no_telp',
    emergency_contacts: 'contact_name',
    'emergency_contacts.0.contact_name': 'contact_name',
    'emergency_contacts.0.relationship': 'relationship',
    'emergency_contacts.0.phone_number': 'phone_number',
};
const mapErrors = (errors) => Object.fromEntries(Object.entries(errors).map(([key, msg]) => [FIELD_MAP[key] ?? key, msg]));

const isPhone = (value) => /^(\+62|62|0)8\d{7,12}$/.test(value.replace(/[\s-]/g, ''));

// Field form: no_telp = Users.phone_number, phone_number = nomor kontak darurat.
export default () => ({
    step: 1,
    total: STEPS.length,
    form: {
        name: '', date_of_birth: '', gender: '',
        no_telp: '', id_card: '', blood_type: '',
        contact_name: '', relationship: '', phone_number: '',
    },
    accountName: '',
    errors: {},
    message: '',
    loading: false,

    get current() { return STEPS[this.step - 1]; },
    get title() { return this.current.title; },
    get subtitle() { return this.current.subtitle; },
    get nextLabel() { return this.current.action; },

    get progress() {
        const pad = (n) => String(n).padStart(2, '0');
        return `${pad(this.step)} / ${pad(this.total)}`;
    },

    // Isi nama dari akun yang sedang login (kalau session tersedia).
    async init() {
        // Deep link per frame Figma: /complete-profile?step=2 (Kontak & identitas), ?step=3 (Kontak darurat).
        const q = parseInt(new URLSearchParams(window.location.search).get('step'), 10);
        if (q >= 1 && q <= STEPS.length) this.step = q;

        try {
            const { data } = await api.get('/api/auth/session');
            this.accountName = data?.data?.name ?? '';
            if (this.accountName && !this.form.name) this.form.name = this.accountName;
        } catch (error) {
            // Halaman ini butuh login.
            if (error.response?.status === 401) window.location.href = '/login';
        }
    },

    validateStep() {
        const f = this.form;
        const e = {};

        if (this.step === 1) {
            if (!f.name.trim()) e.name = 'Nama lengkap wajib diisi.';
            if (!f.date_of_birth) e.date_of_birth = 'Tanggal lahir wajib diisi.';
            if (!f.gender) e.gender = 'Pilih gender.';
        }

        if (this.step === 2) {
            if (!f.no_telp.trim()) e.no_telp = 'Nomor telepon wajib diisi.';
            else if (!isPhone(f.no_telp)) e.no_telp = 'Gunakan nomor telepon Indonesia yang valid, mis. 0812xxxxxxxx.';
            if (!f.id_card.trim()) e.id_card = 'Nomor identitas wajib diisi.';
            else if (!/^\d{12,16}$/.test(f.id_card.trim())) e.id_card = 'Nomor identitas terdiri dari 12–16 angka.';
            if (!f.blood_type) e.blood_type = 'Pilih golongan darah.';
        }

        if (this.step === 3) {
            if (!f.contact_name.trim()) e.contact_name = 'Nama kontak wajib diisi.';
            if (!f.relationship.trim()) e.relationship = 'Hubungan wajib diisi.';
            if (!f.phone_number.trim()) e.phone_number = 'Nomor telepon kontak wajib diisi.';
            else if (!isPhone(f.phone_number)) e.phone_number = 'Gunakan nomor telepon Indonesia yang valid.';
        }

        return e;
    },

    next() {
        this.message = '';
        this.errors = this.validateStep();
        if (Object.keys(this.errors).length) return;

        if (this.step < this.total) {
            this.step++;
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        this.submit();
    },

    back() {
        this.errors = {};
        this.message = '';

        if (this.step > 1) {
            this.step--;
            return;
        }

        if (window.history.length > 1) window.history.back();
        else window.location.href = '/';
    },

    async submit() {
        if (this.loading) return;
        this.loading = true;

        const f = this.form;

        try {
            await api.get('/sanctum/csrf-cookie');
            await api.post('/api/profiles/me', {
                phone_number: f.no_telp.replace(/[\s-]/g, ''),
                date_of_birth: f.date_of_birth,
                gender: f.gender,
                id_card: f.id_card.trim(),
                type_id_card: 'ktp', // TODO: desain belum punya pilihan KTP/SIM
                blood_type: f.blood_type,
                emergency_contacts: [{
                    contact_name: f.contact_name.trim(),
                    relationship: f.relationship.trim(),
                    phone_number: f.phone_number.replace(/[\s-]/g, ''),
                }],
            });

            // Endpoint buat profil tidak menerima nama; kalau diubah di langkah 1, simpan lewat PATCH.
            const name = f.name.trim();
            if (name && name !== this.accountName) await api.patch('/api/profiles/me', { name });

            window.location.href = '/runner'; // Overview runner
        } catch (error) {
            const result = parseHttpError(error);
            this.errors = mapErrors(result.errors);
            this.message = result.message;

            // Loncat ke langkah pertama yang punya error dari server.
            const failed = STEPS.findIndex((s) => s.fields.some((field) => this.errors[field]));
            if (failed >= 0) this.step = failed + 1;
        } finally {
            this.loading = false;
        }
    },
});
