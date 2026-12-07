import { Paginator } from '@/components/paginator';
import type { Paginated } from '@/types/pagination';

export function UserPagination({ users }: { users: Paginated<unknown> }) {
    return (
        <Paginator
            paginator={users}
            itemLabel="akun"
            ariaLabel="Navigasi halaman pengguna"
        />
    );
}
