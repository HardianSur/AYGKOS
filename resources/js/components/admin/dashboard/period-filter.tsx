import { router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes/admin';

export type DashboardFilters = {
    dari: string | null;
    sampai: string | null;
};

const fieldClass =
    'h-10 w-full cursor-pointer rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

export function PeriodFilter({ filters }: { filters: DashboardFilters }) {
    const [values, setValues] = useState({
        dari: filters.dari ?? '',
        sampai: filters.sampai ?? '',
    });
    const active = filters.dari !== null || filters.sampai !== null;

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const query: Record<string, string> = {};

        if (values.dari !== '') {
            query.dari = values.dari;
        }

        if (values.sampai !== '') {
            query.sampai = values.sampai;
        }

        router.get(dashboard.url(), query, {
            preserveState: true,
            replace: true,
        });
    }

    function reset(): void {
        setValues({ dari: '', sampai: '' });
        router.get(dashboard.url(), {}, { preserveState: true, replace: true });
    }

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-xl border border-hairline bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
        >
            <div className="grid gap-2">
                <Label htmlFor="dashboard-period-from" className="text-ink">
                    Dari tanggal
                </Label>
                <Input
                    id="dashboard-period-from"
                    type="date"
                    value={values.dari}
                    max={values.sampai === '' ? undefined : values.sampai}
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
                <Label htmlFor="dashboard-period-until" className="text-ink">
                    Sampai tanggal
                </Label>
                <Input
                    id="dashboard-period-until"
                    type="date"
                    value={values.sampai}
                    min={values.dari === '' ? undefined : values.dari}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            sampai: event.target.value,
                        }))
                    }
                    className={fieldClass}
                />
            </div>

            <div className="flex flex-col gap-2 sm:flex-row lg:justify-end">
                <Button
                    type="submit"
                    className="h-10 cursor-pointer rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                >
                    Terapkan periode
                </Button>
                <Button
                    type="button"
                    variant="secondary"
                    onClick={reset}
                    className="h-10 cursor-pointer rounded-lg"
                >
                    Hapus periode
                </Button>
            </div>

            <p className="text-sm leading-[22px] text-ink-soft sm:col-span-2 lg:col-span-4">
                {active
                    ? 'Kost dan aduan dihitung dari tanggal pengajuan, pengguna dari tanggal pembuatan akun. Kamar tersedia tetap menggambarkan keadaan saat halaman dimuat.'
                    : 'Tanpa rentang tanggal, semua kost, aduan, dan pengguna dihitung. Kamar tersedia adalah keadaan saat halaman dimuat.'}
            </p>
        </form>
    );
}
