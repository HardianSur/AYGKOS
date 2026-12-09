export type Paginated<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    first_page_url: string;
    prev_page_url: string | null;
    next_page_url: string | null;
};
