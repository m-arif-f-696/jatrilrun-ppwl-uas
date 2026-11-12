<?php

use App\Enums\RegistrationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Keys
            $table->foreignUuid('runner_id')->references('id')->on('users')->onDelete('cascade');

            $table->foreignUuid('event_id')
                ->references('id')
                ->on('events')
                ->onDelete('cascade');

            $table->foreignUuid('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('restrict');

            $table->string('bib_number')->nullable();
            $table->unsignedInteger('bib_last_number')->default(0);

            // Status Registrasi Utama
            $table->enum('status', [
                RegistrationStatus::WAITING_PAYMENT->value,
                RegistrationStatus::WAITING_CONFIRMATION->value,
                RegistrationStatus::VERIFIED->value,
                RegistrationStatus::REJECTED->value,
                RegistrationStatus::EXPIRED->value,
                RegistrationStatus::CANCELLED->value,
            ])->default(RegistrationStatus::WAITING_PAYMENT->value);

            $table->timestamp('slot_reserved_until')->nullable();
            $table->timestamps();

            $table->unique(['runner_id', 'event_id'], 'runner_only_one_category_per_event');
            $table->unique(['event_id', 'bib_number'], 'unique_bib_per_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
