import type { InertiaFormProps } from '@inertiajs/react';
import { ImagePlus, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { FormSection } from '@/components/owner/kost-form/form-section';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { RoomTypeFormData, RoomTypePhoto } from './types';

export function PhotosSection({
    form,
    existingPhotos = [],
}: {
    form: InertiaFormProps<RoomTypeFormData>;
    existingPhotos?: RoomTypePhoto[];
}) {
    const { setData } = form;
    const photoError =
        form.errors.photos ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('photos.'),
        )?.[1];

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

    function appendFiles(files: File[]): void {
        setData('photos', [...form.data.photos, ...files]);
        setData('photo_categories', [
            ...form.data.photo_categories,
            ...files.map(() => 'kamar'),
        ]);
    }

    function removeFile(index: number): void {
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

    return (
        <FormSection
            title="Foto tipe kamar"
            description="Maksimal 10 foto JPG, PNG, atau WebP, masing-masing 3 MB. Beri kategori kamar atau kamar mandi dan pilih satu foto utama."
        >
            {existingPhotos.length > 0 && (
                <fieldset className="grid gap-3">
                    <legend className="text-sm font-medium text-ink">
                        Foto tersimpan
                    </legend>
                    <ul className="grid gap-2 sm:grid-cols-2">
                        {existingPhotos.map((photo) => {
                            const removed = form.data.remove_photos.includes(
                                photo.id,
                            );

                            return (
                                <li
                                    key={photo.id}
                                    className="flex flex-col gap-3 rounded-lg border border-hairline bg-canvas p-3 sm:flex-row"
                                >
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
                                                checked={
                                                    form.data
                                                        .primary_photo_id ===
                                                    photo.id
                                                }
                                                disabled={removed}
                                                onChange={() =>
                                                    setData(
                                                        'primary_photo_id',
                                                        photo.id,
                                                    )
                                                }
                                                className="sr-only"
                                            />
                                            <span
                                                aria-hidden="true"
                                                className="grid size-5 place-items-center rounded-full border border-field bg-surface"
                                            >
                                                {form.data.primary_photo_id ===
                                                    photo.id &&
                                                    !removed && (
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
                                                onCheckedChange={(value) =>
                                                    toggleRemove(
                                                        photo.id,
                                                        value === true,
                                                    )
                                                }
                                            />
                                            <span className="text-sm font-medium text-ink">
                                                Hapus foto ini
                                            </span>
                                        </label>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                    <InputError message={form.errors.remove_photos} />
                    <InputError message={form.errors.primary_photo_id} />
                </fieldset>
            )}

            <div className="grid gap-2">
                <Label htmlFor="room-type-photos" className="text-ink">
                    Tambah foto
                </Label>
                <label
                    htmlFor="room-type-photos"
                    className="flex min-h-28 cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-field bg-canvas px-4 py-6 text-center hover:bg-surface has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas"
                >
                    <ImagePlus
                        className="size-7 text-ember-ink"
                        aria-hidden="true"
                    />
                    <span className="text-sm font-medium text-ink">
                        Pilih foto
                    </span>
                    <span className="text-xs leading-4 text-ink-soft">
                        Boleh lebih dari satu file sekaligus.
                    </span>
                    <input
                        id="room-type-photos"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        aria-invalid={Boolean(photoError)}
                        aria-describedby={
                            photoError ? 'room-type-photos-error' : undefined
                        }
                        onChange={(event) => {
                            appendFiles(Array.from(event.target.files ?? []));
                            event.target.value = '';
                        }}
                        className="sr-only"
                    />
                </label>

                {form.data.photos.length > 0 && (
                    <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {form.data.photos.map((file, index) => (
                            <NewPhotoPreview
                                key={`${file.name}-${file.lastModified}`}
                                file={file}
                                category={
                                    form.data.photo_categories[index] ?? 'kamar'
                                }
                                primary={
                                    index === 0 &&
                                    form.data.primary_photo_id === ''
                                }
                                onCategoryChange={(value) => {
                                    setData(
                                        'photo_categories',
                                        form.data.photo_categories.map(
                                            (current, position) =>
                                                position === index
                                                    ? value
                                                    : current,
                                        ),
                                    );
                                }}
                                onRemove={() => removeFile(index)}
                            />
                        ))}
                    </ul>
                )}

                <InputError id="room-type-photos-error" message={photoError} />
            </div>
        </FormSection>
    );
}

function NewPhotoPreview({
    file,
    category,
    primary,
    onCategoryChange,
    onRemove,
}: {
    file: File;
    category: string;
    primary: boolean;
    onCategoryChange: (value: string) => void;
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
            <label
                htmlFor={`category-${file.lastModified}`}
                className="text-xs font-medium text-ink"
            >
                Kategori
                <select
                    id={`category-${file.lastModified}`}
                    value={category}
                    onChange={(event) => onCategoryChange(event.target.value)}
                    className="mt-1 h-10 w-full rounded-lg border border-field bg-surface px-2 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                >
                    <option value="kamar">Kamar</option>
                    <option value="kamar_mandi">Kamar mandi</option>
                </select>
            </label>
        </li>
    );
}
