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
        Schema::create('emergency_contacts', function (Blueprint $table) {
            // Primary Key bertipe UUID
            $table->uuid('id')->primary();

            // Foreign Key ke runners.id (tipe uuid)
            $table->foreignUuid('runner_id')->constrained('runners')->onDelete('cascade');

            $table->string('contact_name');
            $table->string('relationship');
            $table->string('phone_number', 15);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
    }
};
