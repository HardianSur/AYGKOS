import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { roleLabel } from '@/lib/roles';
import { index } from '@/routes/admin/users';
import type { Paginated } from '@/types/pagination';

export type UserRow = {
    id: string;
    name: string;
    email: string;
    role: string | null;
    is_active: boolean;
    created_at: string | null;
    can_toggle: boolean;
    toggle_reason: string | null;
};

export function UserTable({
    users,
    onToggle,
}: {
    users: Paginated<UserRow>;
    onToggle: (user: UserRow) => void;
}) {
    if (users.data.length === 0) {
        return (
            <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed border-field bg-surface px-6 py-12 text-center">
                <p className="text-sm leading-[22px] text-ink-soft">
                    Tidak ada akun yang cocok dengan filter ini.
                </p>
                <Link
                    href={index.url()}
                    className="rounded-sm text-sm font-bold text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                >
                    Lihat semua akun
                </Link>
            </div>
        );
    }

    return (
        <div className="overflow-hidden rounded-xl border border-hairline bg-surface">
            <div className="overflow-x-auto">
                <table className="w-full min-w-[40rem] text-left text-sm">
                    <thead className="border-b border-hairline bg-canvas text-ink-soft">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Pengguna
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Peran
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Status
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {users.data.map((user) => (
                            <tr
                                key={user.id}
                                className="border-b border-hairline last:border-0"
                            >
                                <td className="px-4 py-3">
                                    <div className="flex flex-col gap-0.5">
                                        <span className="font-bold text-ink">
                                            {user.name}
                                        </span>
                                        <span className="text-sm text-ink-soft">
                                            {user.email}
                                        </span>
                                    </div>
                                </td>
                                <td className="px-4 py-3">
                                    <span
                                        className={cn(
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                                            user.role === 'super_admin'
                                                ? 'bg-ember-wash text-ember-ink'
                                                : 'bg-canvas text-ink',
                                        )}
                                    >
                                        {roleLabel(user.role)}
                                    </span>
                                </td>
                                <td className="px-4 py-3">
                                    <span
                                        className={cn(
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                                            user.is_active
                                                ? 'bg-status-approved-bg text-status-approved'
                                                : 'bg-status-inactive-bg text-status-inactive',
                                        )}
                                    >
                                        {user.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </td>
                                <td className="px-4 py-3">
                                    <div className="flex flex-col items-end gap-1">
                                        {user.can_toggle ? (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => onToggle(user)}
                                                className={cn(
                                                    'h-9 cursor-pointer rounded-lg',
                                                    user.is_active
                                                        ? 'border-status-rejected/40 text-status-rejected hover:bg-status-rejected-bg'
                                                        : 'border-status-approved/40 text-status-approved hover:bg-status-approved-bg',
                                                )}
                                            >
                                                {user.is_active
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan'}
                                            </Button>
                                        ) : (
                                            <>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    disabled
                                                    title={
                                                        user.toggle_reason ??
                                                        undefined
                                                    }
                                                    className="h-9 rounded-lg"
                                                >
                                                    Tidak dapat diubah
                                                </Button>
                                                <span className="text-right text-xs leading-4 text-ink-soft">
                                                    {user.toggle_reason}
                                                </span>
                                            </>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
