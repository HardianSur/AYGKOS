import { Head } from '@inertiajs/react';

export default function OwnerDashboard() {
    return (
        <>
            <Head title="Dashboard Pemilik Kost" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-1">
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Dashboard Pemilik Kost
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Ringkasan performa kost Anda akan tampil di sini.
                    </p>
                </header>

                <div className="min-h-56 flex-1 rounded-xl border border-dashed border-field bg-surface" />
            </div>
        </>
    );
}
