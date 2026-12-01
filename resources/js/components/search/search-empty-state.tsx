import { SearchX } from 'lucide-react';

/**
 * Hasil kosong: pesan jelas plus saran memperluas kriteria, tanpa kartu
 * palsu. Saran hanya berupa teks karena setiap filter sudah terlihat di
 * panel samping.
 */
export function SearchEmptyState() {
    return (
        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
            <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                <SearchX className="size-7" aria-hidden="true" />
            </span>

            <div className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">
                    Belum ada kost yang cocok
                </h2>
                <p className="mx-auto max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                    Coba longgarkan kriteria: hapus beberapa centang fasilitas
                    atau aturan, perlebar rentang harga, atau perbesar radius
                    dan pilih lokasi lain agar lebih banyak kost tercakup.
                </p>
            </div>
        </div>
    );
}
