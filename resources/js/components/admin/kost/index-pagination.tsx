import { Paginator } from '@/components/paginator';
import type { Paginated } from '@/types/pagination';

export function IndexPagination({ kosts }: { kosts: Paginated<unknown> }) {
    return (
        <Paginator
            paginator={kosts}
            itemLabel="kost"
            ariaLabel="Navigasi halaman verifikasi kost"
        />
    );
}
