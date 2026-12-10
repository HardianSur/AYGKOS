<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->uuid('deletion_request_id')->nullable();
        });

        DB::table('kosts')
            ->whereNotNull('deletion_requested_at')
            ->whereNull('deletion_request_id')
            ->orderBy('id')
            ->get(['id'])
            ->each(function (object $kost): void {
                DB::table('kosts')
                    ->where('id', $kost->id)
                    ->update(['deletion_request_id' => (string) Str::uuid()]);
            });
    }

    public function down(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->dropColumn('deletion_request_id');
        });
    }
};
