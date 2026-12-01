import { Search } from 'lucide-react';
import { iconNames } from 'lucide-react/dynamic';
import { useState } from 'react';
import { RuleIcon } from '@/components/rule-icon';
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
import { featuredRuleIcons } from './featured-icons';
import { IconGrid } from './icon-grid';
import { searchIcons } from './search';

export function IconPicker({
    value,
    onChange,
    open,
    onOpenChange,
}: {
    value: string;
    onChange: (icon: string) => void;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [query, setQuery] = useState('');

    const keyword = query.trim();
    const icons =
        keyword === ''
            ? featuredRuleIcons
            : searchIcons(iconNames, keyword, 20);

    function handleOpenChange(next: boolean): void {
        if (!next) {
            setQuery('');
        }

        onOpenChange(next);
    }

    return (
        <>
            <Button
                type="button"
                variant="secondary"
                onClick={() => onOpenChange(true)}
                className="h-10 w-full justify-start gap-2 rounded-lg border border-field bg-surface px-3 font-normal text-ink shadow-none hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
            >
                <RuleIcon name={value} className="size-4 text-ember-ink" />
                <span className="truncate">{value}</span>
            </Button>

            <Dialog open={open} onOpenChange={handleOpenChange}>
                <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                    <DialogHeader>
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Pilih ikon aturan
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Cari dalam bahasa Inggris (mis. cigarette, clock).
                            Tampil paling banyak 20 ikon.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="icon-search" className="text-ink">
                            Cari ikon
                        </Label>
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft"
                            />
                            <Input
                                id="icon-search"
                                type="search"
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                autoComplete="off"
                                placeholder="cigarette"
                                className="h-10 rounded-lg border-field bg-surface pl-9 text-ink placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            />
                        </div>
                    </div>

                    <p
                        role="status"
                        aria-live="polite"
                        className={
                            icons.length === 0
                                ? 'rounded-lg border border-hairline bg-canvas px-4 py-6 text-center text-sm leading-[22px] text-ink-soft'
                                : 'sr-only'
                        }
                    >
                        {icons.length === 0 &&
                            `Tidak ada ikon yang cocok dengan “${keyword}”. Coba kata lain dalam bahasa Inggris.`}
                    </p>
                    {icons.length > 0 && (
                        <IconGrid
                            icons={icons}
                            selected={value}
                            onSelect={onChange}
                        />
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => handleOpenChange(false)}
                            className="h-10 rounded-lg"
                        >
                            Selesai
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
