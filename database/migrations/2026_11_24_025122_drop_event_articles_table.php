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
        Schema::dropIfExists('event_articles');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('event_articles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->references('id')->on('events')->onDelete('cascade');
            $table->string('title')->nullable();
            $table->text('rules_regulation')->nullable();
            $table->text('schedule_description')->nullable();
            $table->text('accommodation_info')->nullable();
            $table->timestamps();
        });
    }
};
