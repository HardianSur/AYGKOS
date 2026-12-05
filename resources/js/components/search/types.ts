import type { LandingKost } from '@/components/landing/landing-kost-card';

export type KostType = 'putra' | 'putri' | 'campur';

export type SearchSort = 'terdekat' | 'termurah' | 'termahal' | 'terbaru';

/**
 * Bentuk `filters` dari `SearchKostsRequest::filters()`: seluruh keadaan
 * pencarian berasal dari query string, bukan dari state komponen.
 */
export type SearchFilters = {
    lokasi: string | null;
    kota: string | null;
    lat: number | null;
    lng: number | null;
    harga_min: number | null;
    harga_max: number | null;
    tipe: KostType | null;
    urut: SearchSort;
    radius: number;
    tersedia: boolean;
    fasilitas_umum: string[];
    fasilitas_kamar: string[];
    aturan_kost: string[];
    aturan_kamar: string[];
};

export type GroupKey =
    | 'fasilitas_umum'
    | 'fasilitas_kamar'
    | 'aturan_kost'
    | 'aturan_kamar';

export type MasterOption = {
    id: string;
    name: string;
    icon?: string | null;
};

/** Master fasilitas/aturan dikelompokkan per `scope`. */
export type MasterOptions = Record<string, MasterOption[]>;

export type SearchMarker = {
    id: string;
    name: string;
    latitude: number;
    longitude: number;
    price_from: number;
    url: string | null;
};

export type SearchRule = {
    id: string;
    name: string;
};

/** Kost pada hasil pencarian: kartu landing ditambah data khusus pencarian. */
export type SearchResult = LandingKost & {
    facilities_count: number;
    rules: SearchRule[];
    rules_count: number;
    distance_label: string | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    first_page_url: string;
    prev_page_url: string | null;
    next_page_url: string | null;
};
