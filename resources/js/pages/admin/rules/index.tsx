import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import RuleController from '@/actions/App/Http/Controllers/Admin/RuleController';
import { DeleteRuleDialog } from '@/components/admin/delete-rule-dialog';
import {
    RuleFormDialog,
    type RuleForm,
} from '@/components/admin/rule-form-dialog';
import { RuleTable, type RuleRow } from '@/components/admin/rule-table';
import { Button } from '@/components/ui/button';
import { index as rulesIndex } from '@/routes/admin/rules';

export default function RuleIndex({ rules }: { rules: RuleRow[] }) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<RuleRow | null>(null);
    const [deleting, setDeleting] = useState<RuleRow | null>(null);
    const dialogSession = useRef(0);

    const form = useForm<RuleForm>({
        name: '',
        scope: 'kost',
        icon: 'circle-alert',
    });

    const deleteForm = useForm({ rule: '' });

    const scopeLocked =
        editing !== null && editing.kost_count + editing.room_type_count > 0;

    function openCreate(): void {
        dialogSession.current += 1;
        setEditing(null);
        form.clearErrors();
        form.setData({ name: '', scope: 'kost', icon: 'circle-alert' });
        setDialogOpen(true);
    }

    function openEdit(rule: RuleRow): void {
        dialogSession.current += 1;
        setEditing(rule);
        form.clearErrors();
        form.setData({
            name: rule.name,
            scope: rule.scope,
            icon: rule.icon,
        });
        setDialogOpen(true);
    }

    function submit(event: React.FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const originatingSession = dialogSession.current;
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                if (dialogSession.current === originatingSession) {
                    setDialogOpen(false);
                }
            },
        };

        if (editing !== null) {
            form.put(RuleController.update.url(editing.id), options);

            return;
        }

        form.post(RuleController.store.url(), options);
    }

    function askDelete(rule: RuleRow): void {
        deleteForm.clearErrors();
        deleteForm.setData('rule', rule.id);
        setDeleting(rule);
    }

    function confirmDelete(): void {
        if (deleting === null) {
            return;
        }

        deleteForm.delete(RuleController.destroy.url(deleting.id), {
            preserveScroll: true,
            onSuccess: () => setDeleting(null),
        });
    }

    return (
        <>
            <Head title="Master Peraturan" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Master Peraturan
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Daftar aturan yang boleh dipilih Pemilik Kost pada
                            kost dan tipe kamar.
                        </p>
                    </div>

                    <Button
                        type="button"
                        onClick={openCreate}
                        className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                    >
                        <Plus className="size-4" />
                        Tambah aturan
                    </Button>
                </header>

                <RuleTable
                    rules={rules}
                    onEdit={openEdit}
                    onDelete={askDelete}
                />
            </div>

            <RuleFormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                editingName={editing?.name ?? null}
                scopeLocked={scopeLocked}
                form={form}
                onSubmit={submit}
            />

            <DeleteRuleDialog
                open={deleting !== null}
                name={deleting?.name ?? ''}
                processing={deleteForm.processing}
                error={deleteForm.errors.rule}
                onCancel={() => setDeleting(null)}
                onConfirm={confirmDelete}
            />
        </>
    );
}

RuleIndex.layout = {
    breadcrumbs: [
        {
            title: 'Peraturan',
            href: rulesIndex.url(),
        },
    ],
};
