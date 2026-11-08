<?php

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_change_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Foreign Key ke registrations.id
            $table->foreignUuid('registration_id')
                ->references('id')
                ->on('registrations')
                ->onDelete('cascade');

            $table->enum('type', [
                CategoryChangeType::UPGRADE->value,
                CategoryChangeType::DOWNGRADE->value,
            ]);

            // Relasi Kategori Asal & Kategori Tujuan
            $table->foreignUuid('from_category_id')
                ->nullable()
                ->references('id')
                ->on('categories')
                ->onDelete('set null');

            $table->foreignUuid('to_category_id')
                ->nullable()
                ->references('id')
                ->on('categories')
                ->onDelete('set null');

            $table->enum('status', [
                CategoryChangeStatus::PENDING->value,
                CategoryChangeStatus::APPROVED->value,
                CategoryChangeStatus::REJECTED->value,
            ])->default(CategoryChangeStatus::PENDING->value);

            $table->decimal('price_difference', 12, 2)->default(0.00);
            $table->timestamp('target_slot_reserved_until')->nullable();

            // Audit Review Admin
            $table->foreignUuid('reviewed_by')
                ->nullable()
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->text('reason')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_change_requests');
    }
};
