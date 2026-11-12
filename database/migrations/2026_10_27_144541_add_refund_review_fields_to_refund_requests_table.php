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
            $table->text('refund_terms')->nullable()->after('reason');
            $table->text('rejection_reason')->nullable()->after('refund_amount');
            $table->string('proof_path')->nullable()->after('refunded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table): void {
            $table->dropColumn(['refund_terms', 'rejection_reason', 'proof_path']);
        });
    }
};
