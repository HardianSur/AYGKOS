import { cn } from '@/lib/utils';

const labels: Record<string, string> = {
    menunggu_verifikasi: 'Menunggu Verifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    ditangguhkan: 'Ditangguhkan',
    nonaktif: 'Nonaktif',
};

const styles: Record<string, string> = {
    menunggu_verifikasi: 'bg-status-pending-bg text-status-pending',
    disetujui: 'bg-status-approved-bg text-status-approved',
    ditolak: 'bg-status-rejected-bg text-status-rejected',
    ditangguhkan: 'bg-status-rejected-bg text-status-rejected',
    nonaktif: 'bg-status-inactive-bg text-status-inactive',
};

/**
 * Status is a real label, not decoration, so the text is always shown next to
 * its colour. Unknown values keep a neutral style instead of borrowing a
 * status that would mislead Admin.
 */
export function StatusBadge({ status }: { status: string }) {
    return (
        <span
            className={cn(
                'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                styles[status] ?? 'bg-status-inactive-bg text-status-inactive',
            )}
        >
            {labels[status] ?? 'Status tidak dikenal'}
        </span>
    );
}
