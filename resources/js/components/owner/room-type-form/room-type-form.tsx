import { Link, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { BasicSection } from '@/components/owner/room-type-form/basic-section';
import { FacilitiesSection } from '@/components/owner/room-type-form/facilities-section';
import { PhotosSection } from '@/components/owner/room-type-form/photos-section';
import { RulesSection } from '@/components/owner/room-type-form/rules-section';
import { SpecificationsSection } from '@/components/owner/room-type-form/specifications-section';
import {
    emptyRoomTypeForm,
    formFromRoomType,
    type Facility,
    type RoomType,
    type RoomTypeFormData,
    type Rule,
    type Specification,
} from '@/components/owner/room-type-form/types';
import { Button } from '@/components/ui/button';
import { index, store, update } from '@/routes/owner/kosts/types';

export function RoomTypeForm({
    kostId,
    roomType,
    facilities,
    rules,
    specifications,
}: {
    kostId: string;
    roomType?: RoomType;
    facilities: Facility[];
    rules: Rule[];
    specifications: Specification[];
}) {
    const form = useForm<RoomTypeFormData>(
        roomType === undefined
            ? emptyRoomTypeForm()
            : formFromRoomType(roomType),
    );

    const endpoint =
        roomType === undefined
            ? store.form(kostId)
            : update.form([kostId, roomType.id]);

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.transform((data) => {
            const { primary_photo_id, ...rest } = data;
            const price = Number.parseInt(data.price_per_month, 10);

            return {
                ...rest,
                price_per_month: Number.isNaN(price) ? 0 : price,
                specifications: Object.fromEntries(
                    Object.entries(data.specifications).filter(
                        ([, value]) => value !== '',
                    ),
                ),
                ...(primary_photo_id !== '' ? { primary_photo_id } : {}),
            };
        });

        form.submit(endpoint.method, endpoint.action, {
            forceFormData: true,
        });
    }

    return (
        <form onSubmit={submit} className="space-y-6">
            <BasicSection form={form} />
            <SpecificationsSection
                form={form}
                specifications={specifications}
            />
            <FacilitiesSection form={form} facilities={facilities} />
            <RulesSection form={form} rules={rules} />
            <PhotosSection
                form={form}
                existingPhotos={roomType?.photos ?? []}
            />

            <div className="flex flex-col-reverse gap-3 border-t border-hairline pt-5 sm:flex-row sm:justify-end">
                <Button
                    type="button"
                    variant="secondary"
                    asChild
                    className="min-h-11 rounded-lg"
                >
                    <Link href={index.url(kostId)}>Batal</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    className="min-h-11 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                >
                    {form.processing
                        ? 'Menyimpan tipe kamar…'
                        : roomType === undefined
                          ? 'Simpan tipe kamar'
                          : 'Simpan perubahan'}
                </Button>
            </div>
        </form>
    );
}
