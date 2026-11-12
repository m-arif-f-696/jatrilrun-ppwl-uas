<?php

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi ke Registrations Utama
            $table->foreignUuid('registration_id')
                ->references('id')
                ->on('registrations')
                ->onDelete('cascade');

            // Foreign Key ke Refund_Requests (Nullable, hanya terisi jika jenis transaksi = REFUND)
            $table->foreignUuid('refund_request_id')
                ->nullable()
                ->references('id')
                ->on('refund_requests')
                ->onDelete('set null');

            // Tipe & Arus Uang
            $table->enum('transaction_type', [
                TransactionType::REGISTRATION->value,
                TransactionType::CATEGORY_CHANGE->value,
                TransactionType::REFUND->value,
            ]);
            $table->enum('direction', [
                TransactionDirection::IN->value,
                TransactionDirection::OUT->value,
            ])->default(TransactionDirection::IN->value); // 'IN' = Pemasukan, 'OUT' = Pengeluaran (Refund)
            $table->decimal('amount', 12, 2)->default(0.00);

            // Detail Pembayaran
            $table->enum('payment_method', [
                PaymentMethod::QRIS->value,
                PaymentMethod::TRANSFER_BANK->value,
            ])->nullable();
            $table->enum('payment_status', [
                PaymentStatus::PENDING->value,
                PaymentStatus::APPROVED->value,
                PaymentStatus::REJECTED->value,
                PaymentStatus::EXPIRED->value,
            ])->default(PaymentStatus::PENDING->value);

            $table->timestamp('expired')->nullable();
            $table->string('proof_path')->nullable(); // Bukti Transfer

            // Verifikasi Admin
            $table->foreignUuid('verified_by')
                ->nullable()
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
