<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('alter table rules drop constraint rules_name_unique');

        Schema::table('rules', function (Blueprint $table) {
            $table->string('icon', 64)->default('circle-alert');
        });

        DB::statement('create unique index rules_name_lower_unique on rules (lower(name))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop index rules_name_lower_unique');

        Schema::table('rules', function (Blueprint $table) {
            $table->dropColumn('icon');
        });

        DB::statement('alter table rules add constraint rules_name_unique unique (name)');
    }
};
