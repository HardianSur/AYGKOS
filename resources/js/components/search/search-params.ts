import type { SearchFilters } from '@/components/search/types';

const GROUP_KEYS = [
    'fasilitas_umum',
    'fasilitas_kamar',
    'aturan_kost',
    'aturan_kamar',
] as const;

/** Radius bawaan halaman pencarian; tidak ditulis ke query saat dipakai. */
export const DEFAULT_RADIUS_KM = 1;

/**
 * Ubah keadaan filter menjadi query string yang bersih: nilai kosong
 * dibuang agar tautan pencarian tetap pendek dan dapat dibagikan.
 */
export function toQuery(
    filters: SearchFilters,
): Record<string, string | number | string[]> {
    const query: Record<string, string | number | string[]> = {};

    if (filters.lokasi !== null && filters.lokasi !== '') {
        query.lokasi = filters.lokasi;
    }

    if (filters.kota !== null && filters.kota !== '') {
        query.kota = filters.kota;
    }

    if (filters.lat !== null && filters.lng !== null) {
        query.lat = filters.lat;
        query.lng = filters.lng;

        if (filters.radius !== DEFAULT_RADIUS_KM) {
            query.radius = filters.radius;
        }
    }

    if (filters.harga_min !== null) {
        query.harga_min = filters.harga_min;
    }

    if (filters.harga_max !== null) {
        query.harga_max = filters.harga_max;
    }

    if (filters.tipe !== null) {
        query.tipe = filters.tipe;
    }

    const hasLocation = filters.lat !== null && filters.lng !== null;

    if (filters.urut !== (hasLocation ? 'terdekat' : 'terbaru')) {
        query.urut = filters.urut;
    }

    if (filters.tersedia) {
        query.tersedia = 1;
    }

    for (const key of GROUP_KEYS) {
        if (filters[key].length > 0) {
            query[key] = filters[key];
        }
    }

    return query;
}

/** Tambah atau buang satu ID dari salah satu grup filter. */
export function toggleId(
    filters: SearchFilters,
    key: (typeof GROUP_KEYS)[number],
    id: string,
    checked: boolean,
): SearchFilters {
    const current = filters[key];
    const next = checked
        ? [...current.filter((value) => value !== id), id]
        : current.filter((value) => value !== id);

    return { ...filters, [key]: next };
}

/** Jumlah filter aktif di luar lokasi dan urutan, untuk label tombol mobile. */
export function activeFilterCount(filters: SearchFilters): number {
    const hasLocation = filters.lat !== null && filters.lng !== null;

    return (
        GROUP_KEYS.reduce((count, key) => count + filters[key].length, 0) +
        (filters.harga_min !== null ? 1 : 0) +
        (filters.harga_max !== null ? 1 : 0) +
        (filters.kota !== null ? 1 : 0) +
        (filters.tipe !== null ? 1 : 0) +
        (filters.tersedia ? 1 : 0) +
        (hasLocation && filters.radius !== DEFAULT_RADIUS_KM ? 1 : 0)
    );
}
