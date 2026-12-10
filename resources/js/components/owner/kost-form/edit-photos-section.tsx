import type { InertiaFormProps } from '@inertiajs/react';
import { ImagePlus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { FormSection } from './form-section';
import { PhotoPreview } from './photo-preview';
import type { KostEditForm, SavedPhoto } from './types';

const MAX_PHOTOS = 10;

export function EditPhotosSection({
    form,
    photos,
}: {
    form: InertiaFormProps<KostEditForm>;
    photos: SavedPhoto[];
}) {
    const { setData } = form;
    const photoError =
        form.errors.photos ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('photos.'),
        )?.[1];

    const retained = photos.filter(
        (photo) => !form.data.remove_photos.includes(photo.id),
    );

    // The update action keeps an explicit primary when possible and falls
    // back to the first retained photo. New uploads only become primary when
    // no saved photo is left, so the badges follow the same order.
    const primaryPhotoId =
        form.data.primary_photo_id !== ''
            ? form.data.primary_photo_id
            : retained[0]?.id;

    const remaining = Math.max(
        0,
        MAX_PHOTOS - retained.length - form.data.photos.length,
    );
    const used = Math.min(MAX_PHOTOS - remaining, MAX_PHOTOS);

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
        const accepted = files.slice(0, remaining);

        if (accepted.length === 0) {
            return;
        }

        setData('photos', [...form.data.photos, ...accepted]);
    }

    function removeFile(index: number): void {
        setData(
            'photos',
            form.data.photos.filter((_, position) => position !== index),
        );
    }

    return (
        <FormSection
            title="Foto bangunan"
            description={`Kelola 1 sampai ${MAX_PHOTOS} foto. Hapus foto yang tidak dipakai dan pilih satu foto utama.`}
        >
            {photos.length > 0 && (
                <div className="grid gap-3">
                    <h3 className="text-sm font-medium text-ink">
                        Foto tersimpan
                    </h3>
                    <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {photos.map((photo) => (
                            <SavedPhotoItem
                                key={photo.id}
                                photo={photo}
                                removed={form.data.remove_photos.includes(
                                    photo.id,
                                )}
                                primary={photo.id === primaryPhotoId}
                                onPrimary={() =>
                                    setData('primary_photo_id', photo.id)
                                }
                                onRemove={(checked) =>
                                    toggleRemove(photo.id, checked)
                                }
                            />
                        ))}
                    </ul>
                    <div className="grid gap-1">
                        <InputError message={form.errors.remove_photos} />
                        <InputError message={form.errors.primary_photo_id} />
                    </div>
                </div>
            )}

            <div className="grid gap-2">
                <div className="flex items-baseline justify-between gap-2">
                    <Label htmlFor="kost-photos" className="text-ink">
                        Tambah foto
                    </Label>
                    <span className="text-xs leading-4 text-ink-soft tabular-nums">
                        {used}/{MAX_PHOTOS} foto
                    </span>
                </div>
                <label
                    htmlFor="kost-photos"
                    className={cn(
                        'flex min-h-24 flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-field bg-canvas px-4 py-5 text-center',
                        remaining === 0
                            ? 'cursor-not-allowed opacity-70'
                            : 'cursor-pointer hover:bg-surface has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas',
                    )}
                >
                    <ImagePlus
                        className="size-7 text-ember-ink"
                        aria-hidden="true"
                    />
                    <span className="text-sm font-medium text-ink">
                        {remaining === 0
                            ? 'Batas 10 foto tercapai'
                            : 'Pilih foto'}
                    </span>
                    <span className="text-xs leading-4 text-ink-soft">
                        {remaining === 0
                            ? 'Hapus salah satu foto untuk menambah.'
                            : `Sisa ${remaining} foto. JPG, PNG, atau WebP. Maksimal 3 MB per foto.`}
                    </span>
                    <input
                        id="kost-photos"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        disabled={remaining === 0}
                        aria-invalid={Boolean(photoError)}
                        aria-describedby={
                            photoError ? 'kost-photos-error' : undefined
                        }
                        onChange={(event) => {
                            appendFiles(Array.from(event.target.files ?? []));
                            event.target.value = '';
                        }}
                        className="sr-only"
                    />
                </label>

                {form.data.photos.length > 0 && (
                    <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {form.data.photos.map((file, index) => (
                            <PhotoPreview
                                key={`${file.name}-${file.lastModified}-${index}`}
                                file={file}
                                primary={retained.length === 0 && index === 0}
                                onRemove={() => removeFile(index)}
                            />
                        ))}
                    </ul>
                )}

                <InputError id="kost-photos-error" message={photoError} />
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
    photo: SavedPhoto;
    removed: boolean;
    primary: boolean;
    onPrimary: () => void;
    onRemove: (checked: boolean) => void;
}) {
    return (
        <li
            className={cn(
                'flex flex-col gap-3 rounded-lg border border-hairline bg-canvas p-3',
                removed && 'opacity-60',
            )}
        >
            <div className="relative aspect-video overflow-hidden rounded-md border border-hairline bg-surface">
                <img
                    src={photo.url}
                    alt="Foto kost"
                    loading="lazy"
                    className="size-full object-cover"
                />
                {primary && !removed && (
                    <span className="absolute top-1.5 left-1.5 rounded-sm bg-ink px-1.5 py-0.5 text-[11px] leading-4 font-medium text-canvas">
                        Utama
                    </span>
                )}
                {removed && (
                    <span className="absolute inset-0 grid place-items-center bg-canvas/80 text-sm font-medium text-ink">
                        Akan dihapus
                    </span>
                )}
            </div>
            <div className="flex flex-col gap-2">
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
