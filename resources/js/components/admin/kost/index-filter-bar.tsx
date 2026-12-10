import { router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/kosts';

export type KostFilters = {
    status: string | null;
    dari: string | null;
    sampai: string | null;
    permintaan_hapus: string | null;
};

const statusOptions = [
    ['', 'Semua status'],
    ['menunggu_verifikasi', 'Menunggu Verifikasi'],
    ['disetujui', 'Disetujui'],
    ['ditolak', 'Ditolak'],
    ['ditangguhkan', 'Ditangguhkan'],
    ['nonaktif', 'Nonaktif'],
] as const;

const fieldClass =
    'h-10 w-full cursor-pointer rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

export function IndexFilterBar({ filters }: { filters: KostFilters }) {
    const [values, setValues] = useState({
        status: filters.status ?? '',
        dari: filters.dari ?? '',
        sampai: filters.sampai ?? '',
        permintaan_hapus: filters.permintaan_hapus ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const query: Record<string, string | number> = { page: 1 };

        if (values.status !== '') {
            query.status = values.status;
        }

        if (values.dari !== '') {
            query.dari = values.dari;
        }

        if (values.sampai !== '') {
            query.sampai = values.sampai;
        }

        if (values.permintaan_hapus === '1') {
            query.permintaan_hapus = '1';
        }

        router.get(index.url(), query, {
            preserveState: true,
            replace: true,
        });
    }

    function reset(): void {
        setValues({ status: '', dari: '', sampai: '', permintaan_hapus: '' });
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-xl border border-hairline bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
        >
            <div className="grid gap-2">
                <Label htmlFor="verification-status" className="text-ink">
                    Status
                </Label>
                <select
                    id="verification-status"
                    value={values.status}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            status: event.target.value,
                        }))
                    }
                    className={fieldClass}
                >
                    {statusOptions.map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="verification-from" className="text-ink">
                    Diajukan dari
                </Label>
                <Input
                    id="verification-from"
                    type="date"
                    value={values.dari}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            dari: event.target.value,
                        }))
                    }
                    className={fieldClass}
                />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="verification-until" className="text-ink">
                    Diajukan sampai
                </Label>
                <Input
                    id="verification-until"
                    type="date"
                    value={values.sampai}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            sampai: event.target.value,
                        }))
                    }
                    className={fieldClass}
                />
            </div>

            <div className="flex min-h-11 items-center gap-3">
                <Checkbox
                    id="filter-deletion-request"
                    checked={values.permintaan_hapus === '1'}
                    onCheckedChange={(checked) =>
                        setValues((current) => ({
                            ...current,
                            permintaan_hapus: checked === true ? '1' : '',
                        }))
                    }
                />
                <Label
                    htmlFor="filter-deletion-request"
                    className="cursor-pointer text-sm leading-[22px] text-ink"
                >
                    Permintaan hapus menunggu
                </Label>
            </div>

            <div className="flex flex-col gap-2 sm:col-span-2 sm:flex-row sm:justify-end lg:col-span-4">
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
