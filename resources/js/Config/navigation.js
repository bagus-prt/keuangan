import {
    LayoutDashboard,
    Files,
    FileText,
    FilePlus2,
    History,
    Wallet,
    ChartNoAxesCombined,
    Database,
    Users,
    Settings,
    MapPin,
    FolderKanban,
} from 'lucide-vue-next';

// Definisi menu bersama.
// Satu menu dapat digunakan oleh beberapa role.
export const menuRegistry = {
    dashboard: {
        label: 'Dashboard',
        icon: LayoutDashboard,
        href: '/dashboard',
        enabled: true,
    },

    // Daftar pengajuan untuk seluruh role terkait.
    allRequests: {
        label: 'Daftar Pengajuan',
        icon: Files,
        href: '/payment-requests',
        enabled: true,
    },

    // Pengajuan milik PM.
    myRequests: {
        label: 'Pengajuan Saya',
        icon: FileText,
        href: '/pm/payment-requests',
        enabled: true,
    },

    createRequest: {
        label: 'Buat Pengajuan',
        icon: FilePlus2,
        href: '/pm/payment-requests/create',
        enabled: true,
    },

    disbursements: {
        label: 'Pencairan',
        icon: Wallet,
        href: '/disbursements',
        enabled: true,
    },

    disbursementMonitoring: {
        label: 'Monitoring Pencairan',
        icon: Wallet,
        href: '/disbursements',
        enabled: true,
    },

    disbursementHistory: {
        label: 'Riwayat Pencairan',
        icon: History,
        href: '/disbursements/history',
        enabled: true,
    },

    reports: {
        label: 'Laporan',
        icon: ChartNoAxesCombined,
        href: '/reports',
        enabled: false,
    },

    masterData: {
        label: 'Data Master',
        icon: Database,
        href: null,
        enabled: true,
        children: [
            {
                label: 'Regional',
                icon: MapPin,
                href: '/master-data/regions',
                enabled: true,
            },
            {
                label: 'Proyek',
                icon: FolderKanban,
                href: '/master-data/projects',
                enabled: true,
            },
            {
                label: 'Jenis Pengajuan',
                icon: FileText,
                href: '/master-data/request-types',
                enabled: true,
            },
        ],
    },

    userManagement: {
        label: 'Manajemen Pengguna',
        icon: Users,
        href: '/admin/users',
        enabled: true,
    },

    settings: {
        label: 'Pengaturan',
        icon: Settings,
        href: '/settings',
        enabled: false,
    },
};

// Menu yang tersedia bagi setiap role.
export const menuByRole = {
    'Administrator Sistem': [
        'dashboard',
        'allRequests',
        'disbursementMonitoring',
        'disbursementHistory',
        'reports',
        'masterData',
        'userManagement',
        'settings',
    ],

    'PM': [
        'dashboard',
        'myRequests',
        'createRequest',
    ],

    'Admin Finance': [
        'dashboard',
        'allRequests',
    ],

    'PM Office': [
        'dashboard',
        'allRequests',
    ],

    'Head Admin Finance': [
        'dashboard',
        'allRequests',
        'disbursements',
        'disbursementHistory',
    ],

    'Owner': [
        'dashboard',
        'allRequests',
    ],
};

// Menghasilkan menu berdasarkan role pengguna.
export function getNavigationByRole(roleName) {
    const normalizedRoleName = String(roleName ?? '').trim();
    const menuKeys = Object.entries(menuByRole).find(
        ([registeredRole]) =>
            registeredRole.toLocaleLowerCase('id-ID')
            === normalizedRoleName.toLocaleLowerCase('id-ID')
    )?.[1] ?? [];

    return menuKeys
        .map((key) => menuRegistry[key])
        .filter(Boolean);
}
