<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk daftar & hitungan check-in per event.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->index('checked_in', 'tickets_checked_in_index');
            $table->index(['checked_by', 'checked_in'], 'tickets_checked_by_checked_in_index');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->index(['event_id', 'status'], 'registrations_event_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropIndex('tickets_checked_in_index');
            $table->dropIndex('tickets_checked_by_checked_in_index');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropIndex('registrations_event_status_index');
        });
    }
};
