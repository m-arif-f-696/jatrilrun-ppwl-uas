<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_logs', function (Blueprint $table): void {
            $table->index(['created_at', 'id'], 'registration_logs_created_at_id_index');
            $table->index(['registration_id', 'created_at', 'id'], 'registration_logs_registration_created_at_id_index');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->index(['event_id', 'runner_id'], 'registrations_event_runner_index');
            $table->index(['runner_id', 'event_id'], 'registrations_runner_event_index');
        });
    }

    public function down(): void
    {
        Schema::table('registration_logs', function (Blueprint $table): void {
            $table->dropIndex('registration_logs_created_at_id_index');
            $table->dropIndex('registration_logs_registration_created_at_id_index');
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropIndex('registrations_event_runner_index');
            $table->dropIndex('registrations_runner_event_index');
        });
    }
};
