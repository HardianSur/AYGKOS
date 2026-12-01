import { DynamicIcon, iconNames, type IconName } from 'lucide-react/dynamic';

const knownIcons = new Set<string>(iconNames);

export function isKnownIcon(name: string): name is IconName {
    return knownIcons.has(name);
}

/**
 * Menampilkan ikon lucide dari slug yang tersimpan. Slug yang tidak dikenal
 * menghasilkan `null` agar halaman tetap tampil tanpa galat.
 */
export function RuleIcon({
    name,
    className,
}: {
    name: string;
    className?: string;
}) {
    if (!isKnownIcon(name)) {
        return null;
    }

    return (
        <DynamicIcon
            key={name}
            name={name}
            aria-hidden="true"
            className={className}
        />
    );
}
