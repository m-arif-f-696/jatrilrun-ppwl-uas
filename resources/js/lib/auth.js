// Tujuan setelah login sesuai role dari GET /api/auth/session.
// Role dari backend: 'superadmin' | 'admin' | 'runner'.
export function homeForUser(user) {
    if (user?.role === 'superadmin') return '/superadmin';
    if (user?.role === 'admin') return '/admin';
    return user?.profile_status ? '/runner' : '/complete-profile'; // runner
}
