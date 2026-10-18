<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkpoints', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Key ke route_profiles.id
            $table->foreignUuid('route_profile_id')->references('id')->on('route_profiles')->onDelete('cascade');

            $table->string('name');
            $table->decimal('km_location', 8, 2);
            $table->enum('type', ['Start', 'Checkpoint', 'Aid_Station', 'Finish']);
            $table->string('cut_off_time')->nullable();
            $table->text('notes')->nullable();
            $table->integer('elevation_m')->nullable();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('long', 11, 8)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkpoints');
    }
};
