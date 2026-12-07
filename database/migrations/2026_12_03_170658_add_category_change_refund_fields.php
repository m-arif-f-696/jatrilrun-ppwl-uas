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
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->foreignUuid('category_change_request_id')
                ->nullable()
                ->unique()
                ->constrained('category_change_requests')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropForeign(['category_change_request_id']);
            $table->dropUnique(['category_change_request_id']);
            $table->dropColumn('category_change_request_id');
        });

    }
};
