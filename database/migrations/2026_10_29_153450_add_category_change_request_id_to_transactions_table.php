<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignUuid('category_change_request_id')
                ->nullable()
                ->after('refund_request_id')
                ->constrained('category_change_requests')
                ->nullOnDelete();

            $table->index('category_change_request_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropForeign(['category_change_request_id']);
            $table->dropIndex(['category_change_request_id']);
            $table->dropColumn('category_change_request_id');
        });
    }
};
