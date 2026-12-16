import { Head, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { CreateAdminDialog } from '@/components/admin/user/create-admin-dialog';
import {
    UserFilterBar,
    type UserFilters,
} from '@/components/admin/user/user-filter-bar';
import { UserPagination } from '@/components/admin/user/user-pagination';
import { UserTable, type UserRow } from '@/components/admin/user/user-table';
import { ToggleStatusDialog } from '@/components/admin/user/toggle-status-dialog';
import { Button } from '@/components/ui/button';
import {
    index as usersIndex,
    status as userStatus,
} from '@/routes/admin/users';
import type { Paginated } from '@/types/pagination';

export default function AdminUserIndex({
    users,
    can_create_admin,
    filters,
}: {
    users: Paginated<UserRow>;
    can_create_admin: boolean;
    filters: UserFilters;
}) {
    const [createOpen, setCreateOpen] = useState(false);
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
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Pengguna
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Telusuri akun terdaftar, saring menurut peran dan
                            status, lalu aktifkan atau nonaktifkan akun sesuai
                            kewenangan Anda.
                        </p>
                    </div>

                    {can_create_admin && (
                        <Button
                            type="button"
                            onClick={() => setCreateOpen(true)}
                            className="h-11 shrink-0 cursor-pointer rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            <Plus className="size-4" />
                            Tambah Admin
                        </Button>
                    )}
                </header>

                <UserFilterBar filters={filters} />
                <UserTable users={users} onToggle={askToggle} />
                <UserPagination users={users} />
            </div>

            <CreateAdminDialog
                open={createOpen}
                onCancel={() => setCreateOpen(false)}
            />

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
