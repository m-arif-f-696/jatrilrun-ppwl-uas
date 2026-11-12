<?php

use App\Enums\RefundStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi ke Registrations
            $table->foreignUuid('registration_id')
                ->references('id')
                ->on('registrations')
                ->onDelete('cascade');

            $table->text('reason');

            // Status Pengajuan Refund
            $table->enum('status', [
                RefundStatus::PENDING->value,
                RefundStatus::APPROVED->value,
                RefundStatus::REJECTED->value,
                RefundStatus::REFUNDED->value,
            ])
                ->default(RefundStatus::PENDING->value);

            $table->decimal('refund_percentage', 5, 2)->default(0.00);
            $table->decimal('refund_amount', 12, 2)->default(0.00);

            // Data Rekening Pengembalian
            $table->string('no_rekening');
            $table->string('provider'); // Nama Bank / e-Wallet

            $table->timestamp('requested_at')->useCurrent();

            // Reviewer Admin
            $table->foreignUuid('reviewed_by')
                ->nullable()
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
