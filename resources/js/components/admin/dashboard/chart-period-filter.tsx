import {
    endOfMonth,
    endOfWeek,
    endOfYear,
    format,
    isSameDay,
    parseISO,
    startOfMonth,
    startOfWeek,
    startOfYear,
    subDays,
    subMonths,
    subWeeks,
    subYears,
} from 'date-fns';
import { id as localeId } from 'date-fns/locale';
import { CalendarIcon, XIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';

export type PeriodRange = {
    dari: string | null;
    sampai: string | null;
};

export type DashboardFilters = {
    kost: PeriodRange;
    aduan: PeriodRange;
    kategori: PeriodRange;
    pengguna: PeriodRange;
};

type DateRange = {
    from: Date | undefined;
    to: Date | undefined;
};

type Preset = {
    label: string;
    range: { from: Date; to: Date } | null;
};

type ChartPeriodFilterProps = {
    label: string;
    filters: PeriodRange;
    onSubmit: (range: PeriodRange) => void;
};

const weekOptions = { weekStartsOn: 1 } as const;

const triggerClassName =
    'ml-auto h-11 cursor-pointer gap-2 rounded-lg border-hairline bg-surface px-3 text-xs font-medium text-ink shadow-none hover:bg-surface-raised focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:h-9 sm:text-sm';

function formatDate(date: Date): string {
    return format(date, 'd MMM yyyy', { locale: localeId });
}

function formatRange(range: DateRange): string {
    if (range.from !== undefined && range.to !== undefined) {
        if (isSameDay(range.from, range.to)) {
            return formatDate(range.from);
        }

        return `${formatDate(range.from)} - ${formatDate(range.to)}`;
    }

    if (range.from !== undefined) {
        return `Sejak ${formatDate(range.from)}`;
    }

    if (range.to !== undefined) {
        return `Sampai ${formatDate(range.to)}`;
    }

    return 'Semua';
}

function rangeFromFilters(filters: PeriodRange): DateRange {
    return {
        from: filters.dari === null ? undefined : parseISO(filters.dari),
        to: filters.sampai === null ? undefined : parseISO(filters.sampai),
    };
}

function buildPresets(): Preset[] {
    const today = new Date();
    const yesterday = subDays(today, 1);
    const lastWeek = subWeeks(today, 1);
    const lastMonth = subMonths(today, 1);
    const lastYear = subYears(today, 1);

    return [
        { label: 'Hari ini', range: { from: today, to: today } },
        { label: 'Kemarin', range: { from: yesterday, to: yesterday } },
        {
            label: 'Minggu ini',
            range: { from: startOfWeek(today, weekOptions), to: today },
        },
        {
            label: 'Minggu lalu',
            range: {
                from: startOfWeek(lastWeek, weekOptions),
                to: endOfWeek(lastWeek, weekOptions),
            },
        },
        {
            label: 'Bulan ini',
            range: { from: startOfMonth(today), to: today },
        },
        {
            label: 'Bulan lalu',
            range: {
                from: startOfMonth(lastMonth),
                to: endOfMonth(lastMonth),
            },
        },
        {
            label: 'Tahun ini',
            range: { from: startOfYear(today), to: today },
        },
        {
            label: 'Tahun lalu',
            range: {
                from: startOfYear(lastYear),
                to: endOfYear(lastYear),
            },
        },
        { label: 'Semua', range: null },
    ];
}

function isPresetActive(draft: DateRange, preset: Preset): boolean {
    if (preset.range === null) {
        return draft.from === undefined && draft.to === undefined;
    }

    if (draft.from === undefined || draft.to === undefined) {
        return false;
    }

    return (
        isSameDay(draft.from, preset.range.from) &&
        isSameDay(draft.to, preset.range.to)
    );
}

type FilterPanelProps = {
    draft: DateRange;
    month: Date;
    onChoosePreset: (preset: Preset) => void;
    onSelectRange: (range: DateRange) => void;
    onMonthChange: (month: Date) => void;
    onCancel: () => void;
    onApply: () => void;
};

function FilterPanel({
    draft,
    month,
    onChoosePreset,
    onSelectRange,
    onMonthChange,
    onCancel,
    onApply,
}: FilterPanelProps) {
    const isMobile = useIsMobile();
    const presets = buildPresets();

    return (
        <div className="flex flex-col">
            <div className="flex flex-col sm:flex-row">
                <div
                    role="group"
                    aria-label="Rentang cepat"
                    className="grid grid-cols-2 gap-1 border-b border-hairline p-2 sm:flex sm:w-40 sm:flex-col sm:border-r sm:border-b-0 sm:pt-3"
                >
                    {presets.map((preset) => {
                        const active = isPresetActive(draft, preset);

                        return (
                            <Button
                                key={preset.label}
                                type="button"
                                variant="ghost"
                                aria-pressed={active}
                                onClick={() => onChoosePreset(preset)}
                                className={cn(
                                    'h-11 justify-start rounded-md px-2.5 text-xs font-normal text-ink shadow-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ink sm:h-8 sm:text-sm',
                                    active && 'bg-muted font-medium',
                                )}
                            >
                                {preset.label}
                            </Button>
                        );
                    })}
                </div>

                <div className="p-1 sm:p-2">
                    <Calendar
                        mode="range"
                        selected={draft}
                        onSelect={(range) =>
                            onSelectRange({
                                from: range?.from,
                                to: range?.to,
                            })
                        }
                        month={month}
                        onMonthChange={onMonthChange}
                        numberOfMonths={isMobile ? 1 : 2}
                        locale={localeId}
                        weekStartsOn={1}
                        labels={{
                            labelDayButton: (date) =>
                                format(date, 'PPPP', { locale: localeId }),
                            labelPrevious: () => 'Bulan sebelumnya',
                            labelNext: () => 'Bulan berikutnya',
                        }}
                        className="bg-transparent p-2 [--cell-size:--spacing(11)] sm:[--cell-size:--spacing(8)]"
                    />
                </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-hairline p-3">
                <p className="text-sm font-medium text-ink" aria-live="polite">
                    {formatRange(draft)}
                </p>

                <div className="ml-auto flex gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={onCancel}
                        className="h-11 cursor-pointer rounded-lg px-3 text-ink hover:bg-accent sm:h-9"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={onApply}
                        className="h-11 cursor-pointer rounded-lg bg-ember px-4 font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas sm:h-9 dark:text-canvas"
                    >
                        Terapkan
                    </Button>
                </div>
            </div>
        </div>
    );
}

/**
 * One range control per chart. The trigger sits in the chart card header and
 * opens a preset list plus a calendar; Apply commits the draft to the page
 * query so every chart keeps its own range. Small screens use a dialog so the
 * panel never hangs off the viewport.
 */
export function ChartPeriodFilter({
    label,
    filters,
    onSubmit,
}: ChartPeriodFilterProps) {
    const isMobile = useIsMobile();
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState<DateRange>(() =>
        rangeFromFilters(filters),
    );
    const [month, setMonth] = useState<Date>(() => {
        const applied = rangeFromFilters(filters);

        return applied.from ?? new Date();
    });

    const applied = rangeFromFilters(filters);

    function handleOpenChange(next: boolean): void {
        if (next) {
            const nextDraft = rangeFromFilters(filters);
            setDraft(nextDraft);
            setMonth(nextDraft.from ?? new Date());
        }

        setOpen(next);
    }

    function choosePreset(preset: Preset): void {
        if (preset.range === null) {
            setDraft({ from: undefined, to: undefined });

            return;
        }

        setDraft({ from: preset.range.from, to: preset.range.to });
        setMonth(preset.range.from);
    }

    function apply(): void {
        onSubmit({
            dari:
                draft.from === undefined
                    ? null
                    : format(draft.from, 'yyyy-MM-dd'),
            sampai:
                draft.to === undefined ? null : format(draft.to, 'yyyy-MM-dd'),
        });
        setOpen(false);
    }

    const trigger = (
        <Button
            type="button"
            variant="outline"
            aria-label={`Filter periode ${label}: ${formatRange(applied)}`}
            className={triggerClassName}
        >
            <CalendarIcon className="size-4 text-ink-soft" aria-hidden="true" />
            <span>{formatRange(applied)}</span>
        </Button>
    );

    const panel = (
        <FilterPanel
            draft={draft}
            month={month}
            onChoosePreset={choosePreset}
            onSelectRange={setDraft}
            onMonthChange={setMonth}
            onCancel={() => setOpen(false)}
            onApply={apply}
        />
    );

    if (isMobile) {
        return (
            <Dialog open={open} onOpenChange={handleOpenChange}>
                <DialogTrigger asChild>{trigger}</DialogTrigger>

                <DialogContent
                    className="inset-x-0 top-auto bottom-0 left-0 max-h-[90dvh] w-full max-w-none translate-x-0 translate-y-0 gap-0 overflow-y-auto rounded-t-2xl border-hairline bg-surface p-0 text-ink shadow-floating"
                    showCloseButton={false}
                >
                    <div className="border-b border-hairline p-3 pr-12">
                        <DialogTitle className="font-brand text-base leading-6 font-bold text-ink">
                            Filter periode
                        </DialogTitle>
                        <DialogDescription className="text-xs text-ink-soft">
                            {label}
                        </DialogDescription>
                    </div>

                    {panel}

                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="absolute top-2 right-2 size-11 rounded-lg text-ink-soft hover:bg-accent focus-visible:ring-2 focus-visible:ring-ink"
                        >
                            <XIcon className="size-4" aria-hidden="true" />
                            <span className="sr-only">Tutup</span>
                        </Button>
                    </DialogClose>
                </DialogContent>
            </Dialog>
        );
    }

    return (
        <Popover open={open} onOpenChange={handleOpenChange}>
            <PopoverTrigger asChild>{trigger}</PopoverTrigger>

            <PopoverContent
                align="start"
                sideOffset={8}
                collisionPadding={12}
                className="max-h-[calc(100dvh-2rem)] w-auto max-w-[calc(100vw-1.5rem)] gap-0 overflow-auto rounded-xl border-hairline bg-surface p-0 text-ink shadow-floating"
            >
                {panel}
            </PopoverContent>
        </Popover>
    );
}
