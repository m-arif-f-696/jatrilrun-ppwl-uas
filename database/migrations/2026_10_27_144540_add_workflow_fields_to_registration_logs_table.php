<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registration_logs', function (Blueprint $table): void {
            $table->foreignUuid('related_request_id')
                ->nullable()
                ->after('actor_by')
                ->references('id')
                ->on('category_change_requests')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registration_logs', function (Blueprint $table): void {
            $table->dropForeign(['related_request_id']);
            $table->dropColumn('related_request_id');
        });
    }
};
