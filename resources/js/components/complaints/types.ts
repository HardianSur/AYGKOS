export type ComplaintStatus = 'baru' | 'diproses' | 'selesai';

export type ComplaintSummary = {
    id: string;
    category: string;
    category_label: string;
    title: string;
    status: string;
    created_at: string | null;
    responded_at: string | null;
    admin_response: string | null;
};

export type ComplaintAttachment = {
    id: string;
    name: string;
    url: string;
};

export type ComplaintDetail = ComplaintSummary & {
    description: string;
    kost: {
        id: string;
        name: string;
        city: string;
    } | null;
    room: {
        id: string;
        name: string;
    } | null;
    attachments: ComplaintAttachment[];
};

export type CategoryOption = {
    value: string;
    label: string;
};
