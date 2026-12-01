<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menjaga agar aturan hanya dapat dipasang pada pivot yang sesuai
     * ruang lingkupnya: `kost_rules` untuk `kost`, `room_type_rules` untuk
     * `kamar`.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            create or replace function guard_rule_scope_on_pivot() returns trigger as $$
            declare
                expected_scope text;
            begin
                expected_scope := case tg_table_name
                    when 'kost_rules' then 'kost'
                    else 'kamar'
                end;

                if not exists (
                    select 1 from rules
                    where rules.id = new.rule_id and rules.scope = expected_scope
                ) then
                    raise exception 'rule % does not belong in %', new.rule_id, tg_table_name
                        using errcode = 'check_violation';
                end if;

                return new;
            end;
            $$ language plpgsql
        SQL);

        DB::statement('create trigger kost_rules_scope_guard before insert or update on kost_rules for each row execute function guard_rule_scope_on_pivot()');
        DB::statement('create trigger room_type_rules_scope_guard before insert or update on room_type_rules for each row execute function guard_rule_scope_on_pivot()');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop trigger room_type_rules_scope_guard on room_type_rules');
        DB::statement('drop trigger kost_rules_scope_guard on kost_rules');
        DB::statement('drop function guard_rule_scope_on_pivot()');
    }
};
