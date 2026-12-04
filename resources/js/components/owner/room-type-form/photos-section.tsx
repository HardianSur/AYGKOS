import type { InertiaFormProps } from '@inertiajs/react';
import { ImagePlus, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { FormSection } from '@/components/owner/kost-form/form-section';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type {
    RoomTypeFormData,
    RoomTypePhoto,
    RoomTypePhotoCategory,
} from './types';

const MAX_PHOTOS_PER_CATEGORY = 10;

const photoGroups: { value: RoomTypePhotoCategory; label: string }[] = [
    { value: 'kamar', label: 'Kamar' },
    { value: 'kamar_mandi', label: 'Kamar mandi' },
];

export function PhotosSection({
    form,
    existingPhotos = [],
}: {
    form: InertiaFormProps<RoomTypeFormData>;
    existingPhotos?: RoomTypePhoto[];
}) {
    const { setData } = form;
    const [limitNotice, setLimitNotice] = useState<string | null>(null);
    const photoError =
        form.errors.photos ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('photos.'),
        )?.[1];

    const retainedPhotos = existingPhotos.filter(
        (photo) => !form.data.remove_photos.includes(photo.id),
    );

    // The update action keeps an explicit primary when possible and falls
    // back to the first retained photo. New uploads only become primary when
    // no saved photo is left, so the badge follows the same order.
    const primaryPhotoId =
        form.data.primary_photo_id !== ''
            ? form.data.primary_photo_id
            : retainedPhotos[0]?.id;
    const fallbackNewIndex =
        primaryPhotoId === undefined && form.data.photos.length > 0 ? 0 : -1;

    function toggleRemove(id: string, checked: boolean): void {
        setData(
            'remove_photos',
            checked
                ? [...form.data.remove_photos, id]
                : form.data.remove_photos.filter((value) => value !== id),
        );

        if (checked && form.data.primary_photo_id === id) {
            setData('primary_photo_id', '');
        }
    }

    function appendFiles(category: RoomTypePhotoCategory, files: File[]): void {
        const accepted = files.slice(0, remainingSlots(category));
        const skipped = files.length - accepted.length;

        setLimitNotice(
            skipped > 0
                ? `${skipped} foto tidak ditambahkan karena batas ${MAX_PHOTOS_PER_CATEGORY} foto per kategori.`
                : null,
        );

        if (accepted.length === 0) {
            return;
        }

        setData('photos', [...form.data.photos, ...accepted]);
        setData('photo_categories', [
            ...form.data.photo_categories,
            ...accepted.map(() => category),
        ]);
    }

    function removeFile(index: number): void {
        setLimitNotice(null);
        setData(
            'photos',
            form.data.photos.filter((_, position) => position !== index),
        );
        setData(
            'photo_categories',
            form.data.photo_categories.filter(
                (_, position) => position !== index,
            ),
        );
    }

    function newPhotosFor(category: RoomTypePhotoCategory) {
        return form.data.photos
            .map((file, index) => ({ file, index }))
            .filter(
                ({ index }) =>
                    (form.data.photo_categories[index] ?? 'kamar') === category,
            );
    }

    function remainingSlots(category: RoomTypePhotoCategory): number {
        const saved = retainedPhotos.filter(
            (photo) => photo.category === category,
        ).length;

        return Math.max(
            0,
            MAX_PHOTOS_PER_CATEGORY - saved - newPhotosFor(category).length,
        );
    }

    return (
        <FormSection
            title="Foto tipe kamar"
            description="Unggah foto kamar dan kamar mandi pada kolom masing-masing. Maksimal 10 foto per kategori, berformat JPG, PNG, atau WebP dengan ukuran 3 MB per berkas, lalu pilih satu foto utama."
        >
            {existingPhotos.length > 0 && (
                <div className="grid gap-5">
                    {photoGroups.map((group) => {
                        const photos = existingPhotos.filter(
                            (photo) => photo.category === group.value,
                        );

                        if (photos.length === 0) {
                            return null;
                        }

                        const legendId = `saved-photos-${group.value}`;

                        return (
                            <fieldset
                                key={group.value}
                                className="grid gap-3"
                                aria-labelledby={legendId}
                            >
                                <legend
                                    id={legendId}
                                    className="text-sm font-medium text-ink"
                                >
                                    Foto {group.label}{' '}
                                    <span className="font-normal text-ink-soft">
                                        ({photos.length})
                                    </span>
                                </legend>
                                <ul className="grid gap-2 sm:grid-cols-2">
                                    {photos.map((photo) => (
                                        <SavedPhotoItem
                                            key={photo.id}
                                            photo={photo}
                                            removed={form.data.remove_photos.includes(
                                                photo.id,
                                            )}
                                            primary={
                                                photo.id === primaryPhotoId
                                            }
                                            onPrimary={() =>
                                                setData(
                                                    'primary_photo_id',
                                                    photo.id,
                                                )
                                            }
                                            onRemove={(checked) =>
                                                toggleRemove(photo.id, checked)
                                            }
                                        />
                                    ))}
                                </ul>
                            </fieldset>
                        );
                    })}
                    <div className="grid gap-1">
                        <InputError message={form.errors.remove_photos} />
                        <InputError message={form.errors.primary_photo_id} />
                    </div>
                </div>
            )}

            <div className="grid gap-5">
                {photoGroups.map((group) => {
                    const inputId = `room-type-photos-${group.value}`;
                    const photos = newPhotosFor(group.value);
                    const remaining = remainingSlots(group.value);
                    const full = remaining === 0;
                    const used = Math.min(
                        MAX_PHOTOS_PER_CATEGORY - remaining,
                        MAX_PHOTOS_PER_CATEGORY,
                    );

                    return (
                        <div key={group.value} className="grid gap-2">
                            <div className="flex items-baseline justify-between gap-2">
                                <Label htmlFor={inputId} className="text-ink">
                                    Tambah foto {group.label.toLowerCase()}
                                </Label>
                                <span className="text-xs leading-4 text-ink-soft tabular-nums">
                                    {used}/{MAX_PHOTOS_PER_CATEGORY} foto
                                </span>
                            </div>
                            <label
                                htmlFor={inputId}
                                className={cn(
                                    'flex min-h-24 flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-field bg-canvas px-4 py-5 text-center',
                                    full
                                        ? 'cursor-not-allowed opacity-70'
                                        : 'cursor-pointer hover:bg-surface has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas',
                                )}
                            >
                                <ImagePlus
                                    className="size-7 text-ember-ink"
                                    aria-hidden="true"
                                />
                                <span className="text-sm font-medium text-ink">
                                    {full
                                        ? `Batas 10 foto ${group.label.toLowerCase()} tercapai`
                                        : `Pilih foto ${group.label.toLowerCase()}`}
                                </span>
                                <span className="text-xs leading-4 text-ink-soft">
                                    {full
                                        ? 'Hapus salah satu foto untuk menambah.'
                                        : `Sisa ${remaining} foto. Boleh lebih dari satu file sekaligus.`}
                                </span>
                                <input
                                    id={inputId}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    disabled={full}
                                    aria-invalid={Boolean(photoError)}
                                    aria-describedby={
                                        photoError
                                            ? 'room-type-photos-error'
                                            : undefined
                                    }
                                    onChange={(event) => {
                                        appendFiles(
                                            group.value,
                                            Array.from(
                                                event.target.files ?? [],
                                            ),
                                        );
                                        event.target.value = '';
                                    }}
                                    className="sr-only"
                                />
                            </label>

                            {photos.length > 0 && (
                                <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {photos.map(({ file, index }) => (
                                        <NewPhotoPreview
                                            key={`${index}-${file.name}-${file.lastModified}`}
                                            file={file}
                                            primary={index === fallbackNewIndex}
                                            onRemove={() => removeFile(index)}
                                        />
                                    ))}
                                </ul>
                            )}
                        </div>
                    );
                })}

                {limitNotice !== null && (
                    <p role="status" className="text-xs leading-4 text-ink">
                        {limitNotice}
                    </p>
                )}

                <InputError id="room-type-photos-error" message={photoError} />
            </div>
        </FormSection>
    );
}

function SavedPhotoItem({
    photo,
    removed,
    primary,
    onPrimary,
    onRemove,
}: {
    photo: RoomTypePhoto;
    removed: boolean;
    primary: boolean;
    onPrimary: () => void;
    onRemove: (checked: boolean) => void;
}) {
    return (
        <li className="flex flex-col gap-3 rounded-lg border border-hairline bg-canvas p-3 sm:flex-row">
            <img
                src={photo.url}
                alt={
                    photo.category === 'kamar'
                        ? 'Foto kamar'
                        : 'Foto kamar mandi'
                }
                width={96}
                height={96}
                loading="lazy"
                className="size-24 shrink-0 rounded-md object-cover"
            />
            <div className="flex flex-1 flex-col justify-center gap-2">
                <label className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md bg-surface p-2 has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas">
                    <input
                        type="radio"
                        name="primary_photo_id"
                        value={photo.id}
                        checked={primary && !removed}
                        disabled={removed}
                        onChange={onPrimary}
                        className="sr-only"
                    />
                    <span
                        aria-hidden="true"
                        className="grid size-5 place-items-center rounded-full border border-field bg-surface"
                    >
                        {primary && !removed && (
                            <span className="size-2.5 rounded-full bg-ember-ink" />
                        )}
                    </span>
                    <span className="text-sm font-medium text-ink">
                        Jadikan foto utama
                    </span>
                </label>
                <label className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md bg-surface p-2 has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas">
                    <Checkbox
                        checked={removed}
                        onCheckedChange={(value) => onRemove(value === true)}
                    />
                    <span className="text-sm font-medium text-ink">
                        Hapus foto ini
                    </span>
                </label>
            </div>
        </li>
    );
}

function NewPhotoPreview({
    file,
    primary,
    onRemove,
}: {
    file: File;
    primary: boolean;
    onRemove: () => void;
}) {
    const [url, setUrl] = useState<string | null>(null);

    useEffect(() => {
        const objectUrl = URL.createObjectURL(file);
        setUrl(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);

    return (
        <li className="grid gap-2">
            <div className="relative aspect-square overflow-hidden rounded-lg border border-hairline bg-canvas">
                {url !== null && (
                    <img
                        src={url}
                        alt={file.name}
                        width={320}
                        height={320}
                        className="size-full object-cover"
                    />
                )}
                {primary && (
                    <span className="absolute top-1.5 left-1.5 rounded-sm bg-ink px-1.5 py-0.5 text-[11px] leading-4 font-medium text-canvas">
                        Utama
                    </span>
                )}
                <button
                    type="button"
                    onClick={onRemove}
                    aria-label={`Hapus foto ${file.name}`}
                    className="absolute top-1.5 right-1.5 flex size-11 items-center justify-center rounded-sm bg-ink text-canvas hover:bg-ink/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                >
                    <X className="size-4" aria-hidden="true" />
                </button>
            </div>
            <p className="truncate text-xs leading-4 text-ink-soft">
                {file.name}
            </p>
        </li>
    );
}
