import { FacilityIcon } from '@/components/facility-icon';

export function DetailFacilities({
    facilities,
    rules,
}: {
    facilities: { id: string; name: string; icon: string }[];
    rules: { id: string; name: string }[];
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Fasilitas dan peraturan
            </h2>

            <div className="mt-4 space-y-5">
                <div>
                    <h3 className="text-sm font-bold text-ink">
                        Fasilitas umum
                    </h3>
                    {facilities.length === 0 ? (
                        <p className="mt-2 text-sm leading-[22px] text-ink-soft">
                            Tidak ada fasilitas umum yang dipilih.
                        </p>
                    ) : (
                        <ul className="mt-2 flex flex-wrap gap-2">
                            {facilities.map((facility) => (
                                <li
                                    key={facility.id}
                                    className="inline-flex items-center gap-2 rounded-lg bg-canvas px-3 py-2 text-sm text-ink"
                                >
                                    <FacilityIcon
                                        name={facility.icon}
                                        className="size-4 text-ember-ink"
                                    />
                                    {facility.name}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="border-t border-hairline pt-5">
                    <h3 className="text-sm font-bold text-ink">
                        Peraturan kost
                    </h3>
                    {rules.length === 0 ? (
                        <p className="mt-2 text-sm leading-[22px] text-ink-soft">
                            Tidak ada peraturan yang dipilih.
                        </p>
                    ) : (
                        <ul className="mt-2 flex flex-wrap gap-2">
                            {rules.map((rule) => (
                                <li
                                    key={rule.id}
                                    className="rounded-lg bg-canvas px-3 py-2 text-sm text-ink"
                                >
                                    {rule.name}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </section>
    );
}
