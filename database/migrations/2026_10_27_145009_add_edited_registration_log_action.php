<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE registration_logs MODIFY action ENUM('REGISTERED', 'PAYMENT_SUBMITTED', 'PAYMENT_VERIFIED', 'PAYMENT_REJECTED', 'REGISTRATION_EXPIRED', 'EDITED', 'CATEGORY_CHANGE_REQUESTED', 'CATEGORY_CHANGE_PAYMENT_SUBMITTED', 'CATEGORY_CHANGE_APPROVED', 'CATEGORY_CHANGE_REJECTED', 'REFUND_REQUESTED', 'REFUND_APPROVED', 'REFUND_REJECTED', 'REFUNDED', 'TICKET_ISSUED', 'CHECKED_IN') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE registration_logs MODIFY action ENUM('REGISTERED', 'PAYMENT_SUBMITTED', 'PAYMENT_VERIFIED', 'PAYMENT_REJECTED', 'REGISTRATION_EXPIRED', 'CATEGORY_CHANGE_REQUESTED', 'CATEGORY_CHANGE_PAYMENT_SUBMITTED', 'CATEGORY_CHANGE_APPROVED', 'CATEGORY_CHANGE_REJECTED', 'REFUND_REQUESTED', 'REFUND_APPROVED', 'REFUND_REJECTED', 'REFUNDED', 'TICKET_ISSUED', 'CHECKED_IN') NOT NULL");
    }
};
