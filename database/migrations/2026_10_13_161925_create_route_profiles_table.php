<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Key ke categories.id
            $table->foreignUuid('category_id')->references('id')->on('categories')->onDelete('cascade');

            $table->decimal('distance_km', 8, 2);
            $table->integer('elevation_gain_m');
            $table->integer('elevation_loss_m');
            $table->integer('highest_point_m');
            $table->string('gpx_file');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_profiles');
    }
};
