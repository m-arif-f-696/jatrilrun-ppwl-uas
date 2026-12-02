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
            $table->string('account_holder_name')->nullable()->after('provider');
            $table->boolean('is_event_cancellation')->default(false)->after('proof_path');
            // Refund massal akibat event dibatalkan dibuat sistem tanpa data rekening peserta.
            $table->string('no_rekening')->nullable()->change();
            $table->string('provider')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropColumn(['account_holder_name', 'is_event_cancellation']);
        });
    }
};
