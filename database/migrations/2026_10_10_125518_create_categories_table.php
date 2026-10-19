<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign key ke events.id
            $table->foreignUuid('event_id')->references('id')->on('events')->onDelete('cascade');
            // Foreign key ke category_types.id (nullable jika jenis kategori belum diatur)
            $table->foreignUuid('category_type_id')
                ->nullable()
                ->references('id')
                ->on('category_types')
                ->onDelete('set null');

            $table->decimal('price', 12, 2)->default(0.00);
            $table->integer('quota')->default(0);
            $table->integer('max_participant')->default(0);

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
