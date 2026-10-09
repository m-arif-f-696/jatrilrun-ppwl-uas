<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_admins', function (Blueprint $table) {
            $table->uuid('id')->primary(); // Primary Key CUID
            // Foreign Key ke organizers.id
            $table->foreignUuid('organizer_id')->references('id')->on('organizers')->onDelete('cascade');
            // Foreign Key ke users.id
            $table->foreignUuid('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('position', 100);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_admins');
    }
};
