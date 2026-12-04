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
        Schema::table('specifications', function (Blueprint $table) {
            $table->json('options')->nullable()->after('unit');
        });

        // Existing installations already seeded this master row before the
        // options column existed, so bring it in line without a reseed.
        DB::table('specifications')
            ->where('name', 'Daya Listrik')
            ->update([
                'unit' => 'VA',
                'options' => json_encode(['450', '900', '1300', '2200']),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('specifications', function (Blueprint $table) {
            $table->dropColumn('options');
        });
    }
};
