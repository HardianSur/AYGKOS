/**
 * Token-based styling shared by the admin dashboard charts.
 *
 * Arah desain: chart memakai warna status untuk kost, netral untuk aduan,
 * dan jingga teks sebagai aksen untuk pengguna. Semua nilai memakai variabel
 * token agar mode terang dan gelap ikut tanpa percabangan di JavaScript.
 */
export const chartAxisTick = {
    fill: 'var(--brand-ink-soft)',
    fontSize: 12,
};

export const chartMargin = {
    top: 4,
    right: 16,
    bottom: 4,
    left: 8,
};

export const chartTooltipProps = {
    cursor: { fill: 'var(--brand-ember-wash)' },
    contentStyle: {
        background: 'var(--brand-surface-raised)',
        border: '1px solid var(--brand-hairline)',
        borderRadius: '0.5rem',
        color: 'var(--brand-ink)',
        fontSize: '0.875rem',
        lineHeight: 1.4,
        padding: '0.5rem 0.75rem',
    },
    labelStyle: {
        color: 'var(--brand-ink)',
        fontWeight: 700,
        marginBottom: '0.125rem',
    },
    itemStyle: {
        color: 'var(--brand-ink-soft)',
    },
} as const;

export const chartCanvasClass = 'relative h-full rounded-lg';
