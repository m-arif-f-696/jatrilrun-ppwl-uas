<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mandatory_gears', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign key ke events.id
            $table->foreignUuid('event_id')->references('id')->on('events')->onDelete('cascade');
            // Foreign key ke categories.id
            $table->foreignUuid('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->string('gear_name');
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mandatory_gears');
    }
};
