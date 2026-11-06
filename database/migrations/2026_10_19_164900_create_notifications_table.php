<?php

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // FK Penerima
            $table->foreignUuid('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            // FK Pengirim (Nullable, jika dikirim sistem)
            $table->foreignUuid('from_user_id')
                ->nullable()
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->string('title');
            $table->text('message');

            $table->enum('channel', [
                NotificationChannel::EMAIL->value,
                NotificationChannel::IN_APP->value,
                NotificationChannel::PUSH->value,
                NotificationChannel::ALL->value,
            ])->default(NotificationChannel::IN_APP->value);
            $table->enum('delivery_status', [
                NotificationStatus::PENDING->value,
                NotificationStatus::SENT->value,
                NotificationStatus::FAILED->value,
            ])->default(NotificationStatus::PENDING->value);

            // Mengganti is_read dengan read_at
            $table->timestamp('read_at')->nullable();

            // Data Referensi untuk Deep-Linking di Frontend/Mobile
            $table->string('related_type')->nullable(); // Ex: 'REGISTRATION', 'TRANSACTION'
            $table->uuid('related_id')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Index untuk query list notifikasi cepat
            $table->index(['user_id', 'read_at', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
