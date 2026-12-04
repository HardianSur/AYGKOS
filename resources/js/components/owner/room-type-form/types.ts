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

export type Specification = {
    id: string;
    name: string;
    input_type: 'number' | 'boolean' | 'text';
    unit: string | null;
    options: string[] | null;
};

export type RoomTypePhotoCategory = 'kamar' | 'kamar_mandi';

export type RoomTypePhoto = {
    id: string;
    url: string;
    category: RoomTypePhotoCategory;
    is_primary: boolean;
};

export type RoomType = {
    id: string;
    name: string;
    price_per_month: number;
    total_rooms: number;
    available_rooms: number;
    notes: string | null;
    status: 'aktif' | 'nonaktif';
    facilities: string[];
    rules: string[];
    specifications: Record<string, string>;
    photos: RoomTypePhoto[];
};

export type RoomTypeFormData = {
    name: string;
    price_per_month: string;
    total_rooms: string;
    available_rooms: string;
    notes: string;
    facilities: string[];
    rules: string[];
    specifications: Record<string, string>;
    photos: File[];
    photo_categories: string[];
    remove_photos: string[];
    primary_photo_id: string;
};

export function emptyRoomTypeForm(): RoomTypeFormData {
    return {
        name: '',
        price_per_month: '',
        total_rooms: '',
        available_rooms: '0',
        notes: '',
        facilities: [],
        rules: [],
        specifications: {},
        photos: [],
        photo_categories: [],
        remove_photos: [],
        primary_photo_id: '',
    };
}

export function formFromRoomType(roomType: RoomType): RoomTypeFormData {
    return {
        ...emptyRoomTypeForm(),
        name: roomType.name,
        price_per_month: String(roomType.price_per_month),
        total_rooms: String(roomType.total_rooms),
        available_rooms: String(roomType.available_rooms),
        notes: roomType.notes ?? '',
        facilities: roomType.facilities,
        rules: roomType.rules,
        specifications: roomType.specifications,
        primary_photo_id:
            roomType.photos.find((photo) => photo.is_primary)?.id ?? '',
    };
}
