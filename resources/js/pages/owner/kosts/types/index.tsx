import { Head, Link, router } from '@inertiajs/react';
import { BedDouble, ImageOff, Lock, Plus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { index as kostIndex } from '@/routes/owner/kosts';
import { create, destroy, edit, status } from '@/routes/owner/kosts/types';
import { update as updateAvailableRooms } from '@/routes/owner/room-types/available-rooms';

type RoomTypeStatus = 'aktif' | 'nonaktif' | 'ditangguhkan';

type RoomType = {
    id: string;
    name: string;
    price_per_month: number;
    total_rooms: number;
    available_rooms: number;
    notes: string | null;
    status: RoomTypeStatus;
    photo_url: string | null;
};

type Action =
    | { kind: 'status'; roomType: RoomType }
    | { kind: 'delete'; roomType: RoomType }
    | { kind: 'available'; roomType: RoomType };

const statusStyles: Record<RoomTypeStatus, string> = {
    aktif: 'bg-status-approved-bg text-status-approved',
    nonaktif: 'bg-status-inactive-bg text-status-inactive',
    ditangguhkan: 'bg-ember-wash text-ember-ink',
};

const statusLabels: Record<RoomTypeStatus, string> = {
    aktif: 'Aktif',
    nonaktif: 'Nonaktif',
    ditangguhkan: 'Ditangguhkan',
};

const currency = new Intl.NumberFormat('id-ID');

export default function OwnerRoomTypeIndex({
    kost,
    roomTypes,
    isFrozen,
}: {
    kost: { id: string; name: string };
    roomTypes: RoomType[];
    isFrozen: boolean;
}) {
    const [action, setAction] = useState<Action | null>(null);
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [availableValue, setAvailableValue] = useState('');
    const [availableError, setAvailableError] = useState<string | null>(null);

    function openAvailable(roomType: RoomType): void {
        setError(null);
        setAvailableError(null);
        setAvailableValue(String(roomType.available_rooms));
        setAction({ kind: 'available', roomType });
    }

    function confirmAction(): void {
        if (action === null || processing) {
            return;
        }

        setProcessing(true);
        setError(null);

        const options = {
            preserveScroll: true,
            onFinish: () => {
                setProcessing(false);
                setAction(null);
            },
            onError: () => {
                setError('Aksi gagal. Periksa koneksi lalu coba lagi.');
            },
        };

        if (action.kind === 'available') {
            setAvailableError(null);
            router.patch(
                updateAvailableRooms.url([kost.id, action.roomType.id]),
                { available_rooms: Number(availableValue) },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setAction(null);
                        setAvailableValue('');
                    },
                    onError: (errors) => {
                        setAvailableError(
                            errors.available_rooms ??
                                'Kamar tersedia tidak valid.',
                        );
                    },
                    onFinish: () => setProcessing(false),
                },
            );
            return;
        }

        if (action.kind === 'status') {
            router.patch(
                status.url([kost.id, action.roomType.id]),
                {
                    status:
                        action.roomType.status === 'aktif'
                            ? 'nonaktif'
                            : 'aktif',
                },
                options,
            );
        } else {
            router.delete(destroy.url([kost.id, action.roomType.id]), options);
        }
    }

    return (
        <>
            <Head title="Tipe Kamar" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Tipe kamar
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            {isFrozen
                                ? `Kelola tipe kamar pada ${kost.name}. Pengelolaan dibekukan sampai permintaan hapus diputuskan.`
                                : `Kelola tipe kamar pada ${kost.name}. Tipe baru disimpan nonaktif sampai Anda mengaktifkannya.`}
                        </p>
                    </div>

                    {!isFrozen && (
                        <Button
                            asChild
                            className="min-h-11 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            <Link href={create.url(kost.id)}>
                                <Plus className="size-4" aria-hidden="true" />
                                Tambah tipe kamar
                            </Link>
                        </Button>
                    )}
                </header>

                {isFrozen && (
                    <div
                        role="status"
                        className="flex items-start gap-3 rounded-lg border border-hairline bg-ember-wash p-4 text-ember-ink"
                    >
                        <Lock
                            className="mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <div className="space-y-1">
                            <h2 className="text-sm leading-[22px] font-bold">
                                Tipe kamar dibekukan
                            </h2>
                            <p className="max-w-[70ch] text-sm leading-[22px]">
                                Kost ini sedang menunggu keputusan permintaan
                                hapus. Semua tipe kamar berstatus ditangguhkan
                                dan tidak dapat ditambah, diubah, dihapus, atau
                                diaktifkan sampai permintaan diputuskan.
                            </p>
                        </div>
                    </div>
                )}

                {roomTypes.length === 0 ? (
                    <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
                        <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                            <BedDouble className="size-7" aria-hidden="true" />
                        </span>
                        <div className="space-y-1">
                            <h2 className="text-lg leading-6 font-bold text-ink">
                                Belum ada tipe kamar
                            </h2>
                            <p className="max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                                {isFrozen
                                    ? 'Kost ini belum memiliki tipe kamar. Pengelolaan dibuka kembali setelah permintaan hapus diputuskan.'
                                    : 'Tambahkan tipe kamar beserta harga dan fotonya. Kost hanya tampil kepada pencari kost bila memiliki tipe kamar aktif.'}
                            </p>
                        </div>
                        {!isFrozen && (
                            <Button
                                asChild
                                className="min-h-11 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                            >
                                <Link href={create.url(kost.id)}>
                                    <Plus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Tambah tipe kamar
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : (
                    <ul className="grid gap-4 lg:grid-cols-2">
                        {roomTypes.map((roomType) => (
                            <li key={roomType.id}>
                                <article className="flex h-full flex-col overflow-hidden rounded-lg border border-hairline bg-surface">
                                    {roomType.photo_url === null ? (
                                        <div className="flex aspect-video items-center justify-center gap-2 bg-canvas text-ink-soft">
                                            <ImageOff
                                                className="size-7"
                                                aria-hidden="true"
                                            />
                                            <span className="text-xs leading-4">
                                                Tanpa foto
                                            </span>
                                        </div>
                                    ) : (
                                        <img
                                            src={roomType.photo_url}
                                            alt={`Foto ${roomType.name}`}
                                            width={640}
                                            height={360}
                                            loading="lazy"
                                            className="aspect-video w-full object-cover"
                                        />
                                    )}

                                    <div className="flex flex-1 flex-col gap-3 p-4">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <h2 className="text-lg leading-6 font-bold text-ink">
                                                {roomType.name}
                                            </h2>
                                            <span
                                                className={cn(
                                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                                                    statusStyles[
                                                        roomType.status
                                                    ],
                                                )}
                                            >
                                                {statusLabels[roomType.status]}
                                            </span>
                                        </div>

                                        <dl className="grid grid-cols-2 gap-2 text-sm leading-[22px] text-ink-soft">
                                            <div>
                                                <dt className="text-xs">
                                                    Harga per bulan
                                                </dt>
                                                <dd className="font-bold text-ink tabular-nums">
                                                    Rp{' '}
                                                    {currency.format(
                                                        roomType.price_per_month,
                                                    )}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-xs">
                                                    Kamar tersedia
                                                </dt>
                                                <dd className="font-bold text-ink tabular-nums">
                                                    {roomType.available_rooms}{' '}
                                                    dari {roomType.total_rooms}
                                                </dd>
                                            </div>
                                        </dl>

                                        {roomType.notes !== null &&
                                            roomType.notes !== '' && (
                                                <p className="text-sm leading-[22px] text-ink-soft">
                                                    {roomType.notes}
                                                </p>
                                            )}

                                        {!isFrozen && (
                                            <div className="mt-auto flex flex-wrap gap-2 border-t border-hairline pt-3">
                                                <Button
                                                    variant="secondary"
                                                    asChild
                                                    className="min-h-11 rounded-lg"
                                                >
                                                    <Link
                                                        href={edit.url([
                                                            kost.id,
                                                            roomType.id,
                                                        ])}
                                                    >
                                                        Ubah
                                                    </Link>
                                                </Button>
                                                <Button
                                                    variant="secondary"
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() =>
                                                        openAvailable(roomType)
                                                    }
                                                    className="min-h-11 rounded-lg"
                                                >
                                                    Ubah kamar tersedia
                                                </Button>
                                                <Button
                                                    variant="secondary"
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => {
                                                        setError(null);
                                                        setAction({
                                                            kind: 'status',
                                                            roomType,
                                                        });
                                                    }}
                                                    className="min-h-11 rounded-lg"
                                                >
                                                    {roomType.status === 'aktif'
                                                        ? 'Nonaktifkan'
                                                        : 'Aktifkan'}
                                                </Button>
                                                <Button
                                                    variant="destructive"
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => {
                                                        setError(null);
                                                        setAction({
                                                            kind: 'delete',
                                                            roomType,
                                                        });
                                                    }}
                                                    className="min-h-11 rounded-lg"
                                                >
                                                    Hapus
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                </article>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <ConfirmActionDialog
                action={action}
                processing={processing}
                error={error}
                availableValue={availableValue}
                availableError={availableError}
                onAvailableValueChange={(value) => {
                    setAvailableValue(value);
                    setAvailableError(null);
                }}
                onCancel={() => {
                    setAction(null);
                    setAvailableValue('');
                    setAvailableError(null);
                }}
                onConfirm={confirmAction}
            />
        </>
    );
}

function ConfirmActionDialog({
    action,
    processing,
    error,
    availableValue,
    availableError,
    onAvailableValueChange,
    onCancel,
    onConfirm,
}: {
    action: Action | null;
    processing: boolean;
    error: string | null;
    availableValue: string;
    availableError: string | null;
    onAvailableValueChange: (value: string) => void;
    onCancel: () => void;
    onConfirm: () => void;
}) {
    const deleting = action?.kind === 'delete';
    const updatingAvailable = action?.kind === 'available';

    return (
        <Dialog
            open={action !== null}
            onOpenChange={(next) => {
                if (!next) {
                    onCancel();
                }
            }}
        >
            <DialogContent
                className="rounded-xl border-hairline bg-surface text-ink shadow-floating"
                overlayClassName="bg-scrim"
            >
                <DialogHeader className="text-left">
                    <DialogTitle className="text-lg leading-6 font-bold">
                        {updatingAvailable
                            ? 'Ubah kamar tersedia'
                            : deleting
                              ? 'Hapus tipe kamar?'
                              : action?.roomType.status === 'aktif'
                                ? 'Nonaktifkan tipe kamar?'
                                : 'Aktifkan tipe kamar?'}
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        {updatingAvailable
                            ? `${action?.roomType.name} saat ini ${action?.roomType.available_rooms} dari ${action?.roomType.total_rooms} kamar tersedia.`
                            : deleting
                              ? `${action?.roomType.name} akan dihapus beserta fotonya. Nama tipe kamar dapat dipakai lagi setelah penghapusan.`
                              : action?.roomType.status === 'aktif'
                                ? `${action?.roomType.name} tidak tampil kepada pencari kost setelah dinonaktifkan.`
                                : `${action?.roomType.name} tampil kepada pencari kost setelah diaktifkan.`}
                    </DialogDescription>
                </DialogHeader>

                {updatingAvailable && action !== null && (
                    <div className="grid gap-2">
                        <label
                            htmlFor="available-rooms-input"
                            className="text-sm leading-[22px] font-bold text-ink"
                        >
                            Kamar tersedia
                        </label>
                        <input
                            id="available-rooms-input"
                            type="number"
                            inputMode="numeric"
                            min={0}
                            max={action.roomType.total_rooms}
                            step={1}
                            value={availableValue}
                            onChange={(event) =>
                                onAvailableValueChange(event.target.value)
                            }
                            className="h-10 w-full rounded-lg border border-field bg-surface px-3 text-sm text-ink tabular-nums focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            aria-invalid={availableError !== null}
                            aria-describedby={
                                availableError !== null
                                    ? 'available-rooms-error'
                                    : undefined
                            }
                        />
                        <InputError
                            message={availableError ?? undefined}
                            id="available-rooms-error"
                        />
                    </div>
                )}

                <InputError message={error ?? undefined} />

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={processing}
                            className="min-h-11 rounded-lg"
                        >
                            Batal
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant={deleting ? 'destructive' : 'default'}
                        onClick={onConfirm}
                        disabled={
                            processing ||
                            (updatingAvailable &&
                                (availableValue.trim() === '' ||
                                    Number.isNaN(Number(availableValue))))
                        }
                        className={cn(
                            'min-h-11 rounded-lg',
                            !deleting &&
                                'bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas',
                        )}
                    >
                        {processing
                            ? 'Memproses…'
                            : updatingAvailable
                              ? 'Simpan'
                              : deleting
                                ? 'Ya, hapus'
                                : 'Ya, lanjutkan'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

OwnerRoomTypeIndex.layout = {
    breadcrumbs: [{ title: 'Kost Saya', href: kostIndex.url() }],
};
