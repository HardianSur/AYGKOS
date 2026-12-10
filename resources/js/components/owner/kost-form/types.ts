export type Facility = {
    id: string;
    name: string;
    icon: string;
};

export type Rule = {
    id: string;
    name: string;
    icon: string;
};

export type KostType = 'putra' | 'putri' | 'campur';

export type DocumentKey =
    | 'nib'
    | 'surat_pernyataan'
    | 'domisili_usaha'
    | 'izin_lingkungan'
    | 'izin_kelurahan';

export type Documents = Record<DocumentKey, File | null>;

export type KostForm = {
    name: string;
    address: string;
    city: string;
    latitude: string;
    longitude: string;
    type: KostType;
    description: string;
    facilities: string[];
    rules: string[];
    photos: File[];
    documents: Documents;
};

export type KostStatus =
    | 'menunggu_verifikasi'
    | 'disetujui'
    | 'ditolak'
    | 'ditangguhkan'
    | 'nonaktif';

export type SavedPhoto = {
    id: string;
    url: string;
    is_primary: boolean;
};

export type EditableKost = {
    id: string;
    name: string;
    type: KostType;
    description: string | null;
    status: KostStatus;
    facilities: string[];
    rules: string[];
    photos: SavedPhoto[];
    documents: DocumentKey[];
};

export type KostEditForm = KostForm & {
    remove_photos: string[];
    primary_photo_id: string;
};

export const emptyDocuments: Documents = {
    nib: null,
    surat_pernyataan: null,
    domisili_usaha: null,
    izin_lingkungan: null,
    izin_kelurahan: null,
};

export const optionalDocuments: { key: DocumentKey; label: string }[] = [
    { key: 'domisili_usaha', label: 'Surat keterangan domisili usaha' },
    { key: 'izin_lingkungan', label: 'Izin lingkungan RT/RW' },
    { key: 'izin_kelurahan', label: 'Izin kelurahan/kecamatan' },
];

export const documentLabels: Record<DocumentKey, string> = {
    nib: 'NIB',
    surat_pernyataan: 'Surat pernyataan pemilik bangunan',
    domisili_usaha: 'Surat keterangan domisili usaha',
    izin_lingkungan: 'Izin lingkungan RT/RW',
    izin_kelurahan: 'Izin kelurahan/kecamatan',
};

export function formFromKost(kost: EditableKost): KostEditForm {
    return {
        name: kost.name,
        // Location is submitted by the create form only; the edit endpoint
        // ignores these keys, so they stay empty here.
        address: '',
        city: '',
        latitude: '',
        longitude: '',
        type: kost.type,
        description: kost.description ?? '',
        facilities: kost.facilities,
        rules: kost.rules,
        photos: [],
        documents: { ...emptyDocuments },
        remove_photos: [],
        primary_photo_id:
            kost.photos.find((photo) => photo.is_primary)?.id ?? '',
    };
}

export const kostTypes: { value: KostType; label: string; hint: string }[] = [
    { value: 'putra', label: 'Putra', hint: 'Hanya menerima penghuni putra.' },
    { value: 'putri', label: 'Putri', hint: 'Hanya menerima penghuni putri.' },
    {
        value: 'campur',
        label: 'Campur',
        hint: 'Menerima penghuni putra dan putri.',
    },
];
