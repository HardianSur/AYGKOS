import { Pencil, Trash2 } from 'lucide-react';
import { RuleIcon } from '@/components/rule-icon';
import { Button } from '@/components/ui/button';

export type RuleRow = {
    id: string;
    name: string;
    scope: 'kost' | 'kamar';
    icon: string;
    kost_count: number;
    room_type_count: number;
};

const scopeLabels: Record<RuleRow['scope'], string> = {
    kost: 'Kost',
    kamar: 'Kamar',
};

function usageLabel(rule: RuleRow): string {
    const parts: string[] = [];

    if (rule.kost_count > 0) {
        parts.push(`${rule.kost_count} kost`);
    }

    if (rule.room_type_count > 0) {
        parts.push(`${rule.room_type_count} tipe kamar`);
    }

    return parts.length > 0 ? parts.join(', ') : 'Tidak dipakai';
}

export function RuleTable({
    rules,
    onEdit,
    onDelete,
}: {
    rules: RuleRow[];
    onEdit: (rule: RuleRow) => void;
    onDelete: (rule: RuleRow) => void;
}) {
    return (
        <div className="overflow-hidden rounded-xl border border-hairline bg-surface">
            <div className="overflow-x-auto">
                <table className="w-full min-w-[40rem] text-left text-sm">
                    <thead className="border-b border-hairline bg-canvas text-ink-soft">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Aturan
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Lingkup
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Pemakai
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
                        {rules.map((rule) => {
                            const inUse =
                                rule.kost_count + rule.room_type_count > 0;

                            return (
                                <tr
                                    key={rule.id}
                                    className="border-b border-hairline last:border-0"
                                >
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-3">
                                            <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-ember-wash text-ember-ink">
                                                <RuleIcon
                                                    name={rule.icon}
                                                    className="size-5"
                                                />
                                            </span>
                                            <span className="font-bold text-ink">
                                                {rule.name}
                                            </span>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <span
                                            className={
                                                rule.scope === 'kost'
                                                    ? 'inline-flex rounded-full bg-ember-wash px-2.5 py-0.5 text-xs font-bold text-ember-ink'
                                                    : 'inline-flex rounded-full bg-status-inactive-bg px-2.5 py-0.5 text-xs font-bold text-status-inactive'
                                            }
                                        >
                                            {scopeLabels[rule.scope]}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft tabular-nums">
                                        {usageLabel(rule)}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-1">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Ubah ${rule.name}`}
                                                onClick={() => onEdit(rule)}
                                                className="text-ember-ink hover:bg-ember-wash hover:text-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                                            >
                                                <Pencil className="size-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Hapus ${rule.name}`}
                                                title={
                                                    inUse
                                                        ? 'Aturan masih dipakai kost atau tipe kamar.'
                                                        : undefined
                                                }
                                                disabled={inUse}
                                                onClick={() => onDelete(rule)}
                                                className="text-ink-soft hover:bg-status-rejected-bg hover:text-status-rejected focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {rules.length === 0 && (
                <p className="border-t border-hairline px-4 py-10 text-center text-sm text-ink-soft">
                    Belum ada aturan. Tambahkan aturan pertama agar Pemilik Kost
                    dapat memilihnya.
                </p>
            )}
        </div>
    );
}
