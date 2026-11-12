import { Runner, Admin, SuperAdmin } from '../enums/UserRole';

export const roleRedirectMap = {
    [Runner]: '/runner',
    [Admin]: '/admin',
    [SuperAdmin]: '/superadmin',
};

export const getRedirectForRole = (role) => roleRedirectMap[role] ?? '/';