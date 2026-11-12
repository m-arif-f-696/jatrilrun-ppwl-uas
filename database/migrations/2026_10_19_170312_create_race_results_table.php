<?php

use App\Enums\RaceResultStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('race_results', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Unique Foreign Key ke registrations.id
            // Memastikan 1 pendaftaran hanya memiliki 1 baris hasil lomba
            $table->foreignUuid('registration_id')
                ->references('id')
                ->on('registrations')
                ->onDelete('cascade');

            // Status Penyelesaian Lomba (Standar Lari / Trail Run)
            $table->enum('status', [
                RaceResultStatus::FINISHED->value,
                RaceResultStatus::DNF->value,
                RaceResultStatus::DNS->value,
                RaceResultStatus::DSQ->value,
            ])->default(RaceResultStatus::FINISHED->value);

            // Waktu Finish & Peringkat (Nullable jika peserta DNF/DNS/DSQ)
            $table->time('finish_time')->nullable();
            $table->integer('overall_rank')->nullable();
            $table->integer('category_rank')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('race_results');
    }
};
