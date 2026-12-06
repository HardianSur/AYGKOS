import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import {
    UserFilterBar,
    type UserFilters,
} from '@/components/admin/user/user-filter-bar';
import { UserPagination } from '@/components/admin/user/user-pagination';
import { UserTable, type UserRow } from '@/components/admin/user/user-table';
import { ToggleStatusDialog } from '@/components/admin/user/toggle-status-dialog';
import {
    index as usersIndex,
    status as userStatus,
} from '@/routes/admin/users';
import type { Paginated } from '@/types/pagination';

export default function AdminUserIndex({
    users,
    filters,
}: {
    users: Paginated<UserRow>;
    filters: UserFilters;
}) {
    const [target, setTarget] = useState<UserRow | null>(null);
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | undefined>(undefined);

    function askToggle(user: UserRow): void {
        setError(undefined);
        setTarget(user);
    }

    function confirmToggle(): void {
        if (target === null) {
            return;
        }

        setProcessing(true);

        router.put(
            userStatus.url(target.id),
            { is_active: !target.is_active },
            {
                preserveScroll: true,
                onSuccess: () => setTarget(null),
                onError: (errors) => setError(errors.is_active),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <>
            <Head title="Pengguna" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-1">
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Pengguna
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Telusuri akun terdaftar, saring menurut peran dan
                        status, lalu aktifkan atau nonaktifkan akun sesuai
                        kewenangan Anda.
                    </p>
                </header>

                <UserFilterBar filters={filters} />
                <UserTable users={users} onToggle={askToggle} />
                <UserPagination users={users} />
            </div>

            <ToggleStatusDialog
                open={target !== null}
                user={target}
                processing={processing}
                error={error}
                onCancel={() => setTarget(null)}
                onConfirm={confirmToggle}
            />
        </>
    );
}

AdminUserIndex.layout = {
    breadcrumbs: [
        {
            title: 'Pengguna',
            href: usersIndex.url(),
        },
    ],
};
