<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign key ke organizers.id
            $table->foreignUuid('organizer_id')->references('id')->on('organizers')->onDelete('cascade');

            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['trail_run', 'run', 'virtual_challenge']);

            $table->dateTime('start_date');
            $table->dateTime('end_date');

            $table->string('start_location')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            $table->text('description')->nullable();
            $table->string('banner_image')->nullable();

            // Kebijakan refund default event (dicopy ke Transaction saat refund)
            $table->text('refund_terms')->nullable();
            $table->decimal('refund_percentage', 5, 2)->default(0.00);

            $table->enum('status', [
                'draft', // masih dalam pengerjaan
                'published', // sudah di publikasikan
                'cancelled', // dibatalkan
            ])->default('draft');
            $table->dateTime('registration_open_at')->nullable();
            $table->dateTime('registration_close_at')->nullable();
            // Foreign key ke users.id (nullable) untuk pembuat event
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
