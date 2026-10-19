<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Key ke registrations.id
            $table->foreignUuid('registration_id')
                  ->constrained('registrations')
                  ->onDelete('cascade');

            // Action Enum
            $table->enum('action', [
                // saat daftar
                'REGISTERED',
                'PAYMENT_SUBMITTED',
                'PAYMENT_VERIFIED',
                'PAYMENT_REJECTED',
                'REGISTRATION_EXPIRED',

                // saat mengubah kategori
                'CATEGORY_CHANGE_REQUESTED',
                'CATEGORY_CHANGE_PAYMENT_SUBMITTED',
                'CATEGORY_CHANGE_APPROVED',
                'CATEGORY_CHANGE_REJECTED',

                // saat refund
                'REFUND_REQUESTED',
                'REFUND_APPROVED',
                'REFUND_REJECTED',
                'REFUNDED',

                // saat check-in
                'TICKET_ISSUED',
                'CHECKED_IN'
            ]);

            // Kategori Asal & Tujuan (Nullable)
            $table->foreignUuid('from_category_id')
                  ->nullable()
                  ->references('id')
                  ->on('categories')
                  ->onDelete('set null');

            $table->foreignUuid('to_category_id')
                  ->nullable()
                  ->references('id')
                  ->on('categories')
                  ->onDelete('set null');

            // Pengubah Data (Admin atau Runner)
            $table->foreignUuid('actor_by')
                  ->nullable()
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_logs');
    }
};