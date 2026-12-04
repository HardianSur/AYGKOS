<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Nama tipe kamar hanya perlu unik di antara baris yang belum dihapus,
     * supaya nama dari tipe kamar yang dihapus lunak dapat dipakai kembali.
     */
    public function up(): void
    {
        DB::statement('alter table room_types drop constraint room_types_kost_id_name_unique');
        DB::statement(<<<'SQL'
            create unique index room_types_kost_id_name_active_unique
            on room_types (kost_id, name) where deleted_at is null
        SQL);
    }

    /**
     * Reverse the migrations.
     *
     * Baris yang sudah dihapus lunak boleh memakai nama yang sama dengan
     * baris aktif. Constraint lama menghitung semua baris, jadi duplikat
     * diberi akhiran unik lebih dulu agar rollback tidak gagal.
     */
    public function down(): void
    {
        $this->renameDuplicateNames();

        DB::statement('drop index room_types_kost_id_name_active_unique');
        DB::statement('alter table room_types add constraint room_types_kost_id_name_unique unique (kost_id, name)');
    }

    /**
     * Keep the live row's name and suffix the later duplicates.
     */
    private function renameDuplicateNames(): void
    {
        $rows = DB::table('room_types')
            ->select(['id', 'kost_id', 'name', 'deleted_at'])
            ->orderByRaw('deleted_at nulls first')
            ->orderBy('id')
            ->get();

        $used = [];

        foreach ($rows as $row) {
            $used[(string) $row->kost_id][(string) $row->name] = true;
        }

        $seen = [];

        foreach ($rows as $row) {
            $kostId = (string) $row->kost_id;
            $name = (string) $row->name;
            $key = $kostId.'|'.$name;

            if (! isset($seen[$key])) {
                $seen[$key] = true;

                continue;
            }

            $suffix = 2;

            do {
                $suffixText = " (dihapus {$suffix})";
                $candidate = mb_substr($name, 0, 100 - mb_strlen($suffixText)).$suffixText;
                $suffix++;
            } while (isset($used[$kostId][$candidate]));

            DB::table('room_types')->where('id', $row->id)->update(['name' => $candidate]);
            $used[$kostId][$candidate] = true;
        }
    }
};
