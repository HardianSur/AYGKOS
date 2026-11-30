import type { InertiaFormProps } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { IconPicker } from '@/components/icon-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type RuleScope = 'kost' | 'kamar';

export type RuleForm = {
    name: string;
    scope: RuleScope;
    icon: string;
};

export function RuleFormDialog({
    open,
    onOpenChange,
    editingName,
    scopeLocked,
    form,
    onSubmit,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editingName: string | null;
    scopeLocked: boolean;
    form: InertiaFormProps<RuleForm>;
    onSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
}) {
    const [pickerOpen, setPickerOpen] = useState(false);
    const returnFocusElement = useRef<HTMLElement | null>(null);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="border-hairline bg-surface text-ink shadow-floating"
                onOpenAutoFocus={() => {
                    const activeElement = document.activeElement;
                    returnFocusElement.current =
                        activeElement instanceof HTMLElement
                            ? activeElement
                            : null;
                }}
                onCloseAutoFocus={(event) => {
                    const element = returnFocusElement.current;
                    returnFocusElement.current = null;

                    if (element !== null) {
                        event.preventDefault();
                        element.focus();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle className="text-lg leading-6 font-bold">
                        {editingName === null ? 'Tambah aturan' : 'Ubah aturan'}
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        {editingName === null
                            ? 'Aturan baru langsung tersedia untuk dipilih Pemilik Kost.'
                            : 'Perubahan nama dan ikon berlaku pada semua kost dan tipe kamar yang memakainya.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-5">
                    <div className="grid gap-2">
                        <Label htmlFor="rule-name" className="text-ink">
                            Nama aturan
                        </Label>
                        <Input
                            id="rule-name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            required
                            maxLength={100}
                            autoComplete="off"
                            placeholder="Contoh: Dilarang merokok di dalam kamar"
                            aria-invalid={Boolean(form.errors.name)}
                            className="h-10 rounded-lg border-field bg-surface text-ink placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                        />
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="rule-scope" className="text-ink">
                            Ruang lingkup
                        </Label>
                        <Select
                            value={form.data.scope}
                            onValueChange={(value) =>
                                form.setData('scope', value as RuleScope)
                            }
                            disabled={scopeLocked}
                        >
                            <SelectTrigger
                                id="rule-scope"
                                aria-invalid={Boolean(form.errors.scope)}
                                className="h-10 w-full rounded-lg border-field bg-surface text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent className="border-hairline bg-surface text-ink">
                                <SelectItem
                                    value="kost"
                                    className="focus:bg-ember-wash focus:text-ember-ink"
                                >
                                    Kost
                                </SelectItem>
                                <SelectItem
                                    value="kamar"
                                    className="focus:bg-ember-wash focus:text-ember-ink"
                                >
                                    Kamar
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p className="text-xs leading-4 text-ink-soft">
                            {scopeLocked
                                ? 'Ruang lingkup terkunci karena aturan masih dipakai.'
                                : 'Kost dipakai seluruh kost, kamar khusus tipe kamar.'}
                        </p>
                        <InputError message={form.errors.scope} />
                    </div>

                    <div className="grid gap-2">
                        <span className="text-sm font-medium text-ink">
                            Ikon
                        </span>
                        <IconPicker
                            value={form.data.icon}
                            onChange={(icon) => form.setData('icon', icon)}
                            open={pickerOpen}
                            onOpenChange={setPickerOpen}
                        />
                        <InputError message={form.errors.icon} />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => onOpenChange(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            {form.processing ? 'Menyimpan…' : 'Simpan'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
