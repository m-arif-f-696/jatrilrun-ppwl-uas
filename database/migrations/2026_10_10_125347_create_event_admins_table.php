<?php

use App\Enums\EventRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_admins', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign key ke events.id
            $table->foreignUuid('event_id')->references('id')->on('events')->onDelete('cascade');
            // Foreign key ke users.id
            $table->foreignUuid('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->enum('permission', [EventRole::View->value, EventRole::Edit->value, EventRole::Leader->value])->default(EventRole::View->value);
            $table->timestamps();

            // Menambahkan index untuk kolom event_id dan admin_id
            $table->index(['event_id', 'admin_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_admins');
    }
};
