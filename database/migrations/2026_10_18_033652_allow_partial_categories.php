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
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->nullable()->default(null)->change();
            $table->integer('quota')->nullable()->default(null)->change();
            $table->integer('max_participant')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->default(0.00)->nullable(false)->change();
            $table->integer('quota')->default(0)->nullable(false)->change();
            $table->integer('max_participant')->default(0)->nullable(false)->change();
        });
    }
};
