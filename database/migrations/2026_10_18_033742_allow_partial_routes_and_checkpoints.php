<?php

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
        Schema::table('route_profiles', function (Blueprint $table) {
            $table->decimal('distance_km', 8, 2)->nullable()->change();
            $table->integer('elevation_gain_m')->nullable()->change();
            $table->integer('elevation_loss_m')->nullable()->change();
            $table->integer('highest_point_m')->nullable()->change();
            $table->string('gpx_file')->nullable()->change();
        });

        Schema::table('checkpoints', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->decimal('km_location', 8, 2)->nullable()->change();
            $table->enum('type', ['Start', 'Checkpoint', 'Aid_Station', 'Finish'])->nullable()->change();
        });

        Schema::table('mandatory_gears', function (Blueprint $table) {
            $table->string('gear_name')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('route_profiles', function (Blueprint $table) {
            $table->decimal('distance_km', 8, 2)->nullable(false)->change();
            $table->integer('elevation_gain_m')->nullable(false)->change();
            $table->integer('elevation_loss_m')->nullable(false)->change();
            $table->integer('highest_point_m')->nullable(false)->change();
            $table->string('gpx_file')->nullable(false)->change();
        });

        Schema::table('checkpoints', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->decimal('km_location', 8, 2)->nullable(false)->change();
            $table->enum('type', ['Start', 'Checkpoint', 'Aid_Station', 'Finish'])->nullable(false)->change();
        });

        Schema::table('mandatory_gears', function (Blueprint $table) {
            $table->string('gear_name')->nullable(false)->change();
        });
    }
};
