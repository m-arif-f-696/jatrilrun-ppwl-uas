<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu finish disimpan sebagai total detik agar event ultra (>24 jam, mis. 100K) tetap muat;
     * kolom TIME hanya sampai 23:59:59. Satu registrasi juga hanya boleh punya satu hasil.
     */
    public function up(): void
    {
        Schema::table('race_results', function (Blueprint $table) {
            $table->unsignedInteger('finish_time_seconds')->nullable()->after('status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('UPDATE race_results SET finish_time_seconds = TIME_TO_SEC(finish_time) WHERE finish_time IS NOT NULL');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('UPDATE race_results SET finish_time_seconds = EXTRACT(EPOCH FROM finish_time)::integer WHERE finish_time IS NOT NULL');
        }

        Schema::table('race_results', function (Blueprint $table) {
            $table->dropColumn('finish_time');
            $table->unique('registration_id', 'race_results_registration_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('race_results', function (Blueprint $table) {
            $table->dropUnique('race_results_registration_id_unique');
            $table->time('finish_time')->nullable()->after('status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('UPDATE race_results SET finish_time = SEC_TO_TIME(LEAST(finish_time_seconds, 86399)) WHERE finish_time_seconds IS NOT NULL');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('UPDATE race_results SET finish_time = make_interval(secs => LEAST(finish_time_seconds, 86399))::time WHERE finish_time_seconds IS NOT NULL');
        }

        Schema::table('race_results', function (Blueprint $table) {
            $table->dropColumn('finish_time_seconds');
        });
    }
};
