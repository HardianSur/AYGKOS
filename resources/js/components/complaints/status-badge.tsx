import { cn } from '@/lib/utils';

const labels: Record<string, string> = {
    baru: 'Baru',
    diproses: 'Diproses',
    selesai: 'Selesai',
};

const styles: Record<string, string> = {
    baru: 'bg-status-pending-bg text-status-pending',
    diproses: 'bg-ember-wash text-ember-ink',
    selesai: 'bg-status-approved-bg text-status-approved',
};

/**
 * Status aduan selalu tampil sebagai teks, bukan hanya warna, agar tetap
 * terbaca tanpa membedakan warna.
 */
export function ComplaintStatusBadge({ status }: { status: string }) {
    return (
        <span
            className={cn(
                'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                styles[status] ?? 'bg-status-inactive-bg text-status-inactive',
            )}
        >
            {labels[status] ?? status}
        </span>
    );
}
