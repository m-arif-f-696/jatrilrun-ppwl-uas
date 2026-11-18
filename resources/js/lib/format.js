const dash = '—';

// "250000.00" -> "Rp250.000"
export const formatRupiah = (value) => {
    if (value === null || value === undefined || value === '') return dash;

    const number = Number(value);

    return Number.isNaN(number) ? String(value) : 'Rp' + Math.round(number).toLocaleString('id-ID');
};

// 300000 -> "+Rp300.000", -150000 -> "-Rp150.000"
export const formatSignedRupiah = (value) => {
    if (value === null || value === undefined || value === '') return dash;

    const number = Number(value);

    if (Number.isNaN(number)) return String(value);

    const sign = number > 0 ? '+' : number < 0 ? '-' : '';

    return sign + 'Rp' + Math.round(Math.abs(number)).toLocaleString('id-ID');
};

// ISO 8601 -> "13 November 2026 · 12.14"
export const formatDateTime = (value) => {
    if (!value) return dash;

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return String(value);

    const datePart = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
    const timePart = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).format(date).replace(':', '.');

    return `${datePart} · ${timePart}`;
};
