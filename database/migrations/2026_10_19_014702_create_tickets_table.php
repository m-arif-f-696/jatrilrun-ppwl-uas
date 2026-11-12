<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Key ke registrations.id
            $table->foreignUuid('registration_id')
                  ->references('id')
                  ->on('registrations')
                  ->onDelete('cascade');

            $table->string('token')->unique();

            $table->dateTime('checked_in')->nullable();

            $table->foreignUuid('checked_by')
                  ->nullable()
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};