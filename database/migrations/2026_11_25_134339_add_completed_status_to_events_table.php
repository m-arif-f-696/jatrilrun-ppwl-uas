<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status `completed`: race result sudah diunggah dan event ditandai selesai.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published', 'cancelled', 'completed'])->default('draft')->change();
        });
    }

    public function down(): void
    {
        DB::table('events')->where('status', 'completed')->update(['status' => 'published']);

        Schema::table('events', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published', 'cancelled'])->default('draft')->change();
        });
    }
};
