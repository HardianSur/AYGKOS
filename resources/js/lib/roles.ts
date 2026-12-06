/**
 * Satu sumber label peran dan kewenangan admin untuk seluruh antarmuka.
 *
 * Nilai di basis data tetap `snake_case`; yang diterjemahkan hanya tampilannya.
 */
export const roleLabels: Record<string, string> = {
    customer: 'Customer',
    pemilik_kost: 'Pemilik Kost',
    admin: 'Admin',
    super_admin: 'Super Admin',
};

export function roleLabel(role: string | null | undefined): string {
    return role ? (roleLabels[role] ?? role) : '-';
}

/**
 * Super Admin mewarisi seluruh kewenangan Admin, jadi keduanya dianggap admin.
 */
export function isAdminRole(role: string | null | undefined): boolean {
    return role === 'admin' || role === 'super_admin';
}
