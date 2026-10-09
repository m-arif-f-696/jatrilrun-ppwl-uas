import axios from 'axios';

// Satu instance Axios untuk semua request ke Laravel (session cookie + CSRF).
const api = axios.create({
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export default api;
