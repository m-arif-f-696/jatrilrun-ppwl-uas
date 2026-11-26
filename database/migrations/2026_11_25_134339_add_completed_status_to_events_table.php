<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status `completed`: race result sudah diunggah dan event ditandai selesai.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            Schema::table('events', function (Blueprint $table) {
                $table->enum('status', ['draft', 'published', 'cancelled', 'completed'])->default('draft')->change();
            });
        }

        $this->syncPostgresStatusConstraint(['draft', 'published', 'cancelled', 'completed']);
    }

    public function down(): void
    {
        DB::table('events')->where('status', 'completed')->update(['status' => 'published']);

        if (DB::getDriverName() !== 'pgsql') {
            Schema::table('events', function (Blueprint $table) {
                $table->enum('status', ['draft', 'published', 'cancelled'])->default('draft')->change();
            });
        }

        $this->syncPostgresStatusConstraint(['draft', 'published', 'cancelled']);
    }

    /**
     * PostgreSQL menyimpan enum sebagai varchar + CHECK constraint yang tidak ikut berubah lewat change().
     *
     * @param  list<string>  $statuses
     */
    private function syncPostgresStatusConstraint(array $statuses): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $list = implode(', ', array_map(fn (string $status): string => "'{$status}'", $statuses));

        DB::statement('ALTER TABLE events DROP CONSTRAINT IF EXISTS events_status_check');
        DB::statement("ALTER TABLE events ADD CONSTRAINT events_status_check CHECK (status::text IN ({$list}))");
    }
};
