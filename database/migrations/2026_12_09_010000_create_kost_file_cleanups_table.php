<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kost_file_cleanups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('kost_id')->nullable()->index();
            $table->string('disk', 50);
            $table->text('path');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->timestamp('cleaned_at')->nullable()->index();
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kost_file_cleanups');
    }
};
