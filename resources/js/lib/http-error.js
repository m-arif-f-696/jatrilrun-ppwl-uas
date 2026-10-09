// Ubah error Axios menjadi { errors, message } untuk ditampilkan di form.
export function parseHttpError(error) {
    const { status, data } = error.response ?? {};

    // Backend membalas 400 (ApiRequest) atau 422 (bawaan Laravel) untuk validasi.
    if ([400, 422].includes(status) && data?.errors) {
        const errors = Object.fromEntries(
            Object.entries(data.errors).map(([field, list]) => [field, [].concat(list)[0]]),
        );
        return { errors, message: '' };
    }

    if (status === 419) {
        return { errors: {}, message: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.' };
    }

    // Pesan dari backend (mis. kredensial salah) dipakai kalau ada.
    if (status >= 400 && status < 500 && typeof data?.message === 'string') {
        return { errors: {}, message: data.message };
    }

    return { errors: {}, message: 'Terjadi kesalahan. Coba lagi nanti.' };
}