import { router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { roleLabels } from '@/lib/roles';
import { index } from '@/routes/admin/users';

export type UserFilters = {
    role: string | null;
    status: string | null;
    q: string | null;
};

const roleOptions: [string, string][] = [
    ['', 'Semua peran'],
    ...Object.entries(roleLabels),
];

const statusOptions: [string, string][] = [
    ['', 'Semua status'],
    ['aktif', 'Aktif'],
    ['nonaktif', 'Nonaktif'],
];

const selectClass =
    'h-10 w-full cursor-pointer rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

const inputClass =
    'h-10 w-full cursor-text rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

export function UserFilterBar({ filters }: { filters: UserFilters }) {
    const [values, setValues] = useState({
        role: filters.role ?? '',
        status: filters.status ?? '',
        q: filters.q ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const query: Record<string, string | number> = { page: 1 };

        if (values.role !== '') {
            query.role = values.role;
        }

        if (values.status !== '') {
            query.status = values.status;
        }

        const search = values.q.trim();

        if (search !== '') {
            query.q = search;
        }

        router.get(index.url(), query, {
            preserveState: true,
            replace: true,
        });
    }

    function reset(): void {
        setValues({ role: '', status: '', q: '' });
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-xl border border-hairline bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
        >
            <div className="grid gap-2">
                <Label htmlFor="user-role" className="text-ink">
                    Peran
                </Label>
                <select
                    id="user-role"
                    value={values.role}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            role: event.target.value,
                        }))
                    }
                    className={selectClass}
                >
                    {roleOptions.map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="user-status" className="text-ink">
                    Status
                </Label>
                <select
                    id="user-status"
                    value={values.status}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            status: event.target.value,
                        }))
                    }
                    className={selectClass}
                >
                    {statusOptions.map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="user-search" className="text-ink">
                    Cari nama atau email
                </Label>
                <Input
                    id="user-search"
                    type="search"
                    value={values.q}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            q: event.target.value,
                        }))
                    }
                    placeholder="Nama atau email"
                    className={inputClass}
                />
            </div>

            <div className="flex flex-col gap-2 sm:flex-row lg:justify-end">
                <Button
                    type="submit"
                    className="h-10 cursor-pointer rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                >
                    Terapkan filter
                </Button>
                <Button
                    type="button"
                    variant="secondary"
                    onClick={reset}
                    className="h-10 cursor-pointer rounded-lg"
                >
                    Hapus filter
                </Button>
            </div>
        </form>
    );
}
