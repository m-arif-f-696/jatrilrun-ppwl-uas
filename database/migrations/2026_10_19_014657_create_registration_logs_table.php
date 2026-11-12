<?php

use App\Enums\RegistrationAction;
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
                RegistrationAction::REGISTERED->value,
                RegistrationAction::PAYMENT_SUBMITTED->value,
                RegistrationAction::PAYMENT_VERIFIED->value,
                RegistrationAction::PAYMENT_REJECTED->value,
                RegistrationAction::REGISTRATION_EXPIRED->value,

                // saat mengubah kategori
                RegistrationAction::CATEGORY_CHANGE_REQUESTED->value,
                RegistrationAction::CATEGORY_CHANGE_PAYMENT_SUBMITTED->value,
                RegistrationAction::CATEGORY_CHANGE_APPROVED->value,
                RegistrationAction::CATEGORY_CHANGE_REJECTED->value,

                // saat refund
                RegistrationAction::REFUND_REQUESTED->value,
                RegistrationAction::REFUND_APPROVED->value,
                RegistrationAction::REFUND_REJECTED->value,
                RegistrationAction::REFUNDED->value,

                // saat check-in
                RegistrationAction::TICKET_ISSUED->value,
                RegistrationAction::CHECKED_IN->value,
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
