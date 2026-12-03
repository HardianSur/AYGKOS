export type NotificationItem = {
    id: string;
    type: string;
    message: string;
    reference_type: string | null;
    read_at: string | null;
    created_at: string | null;
};

export type UnreadNotifications = {
    count: number;
    latest: NotificationItem[];
};
