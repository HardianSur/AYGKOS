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
     */
    public function down(): void
    {
        DB::statement('drop index room_types_kost_id_name_active_unique');
        DB::statement('alter table room_types add constraint room_types_kost_id_name_unique unique (kost_id, name)');
    }
};
