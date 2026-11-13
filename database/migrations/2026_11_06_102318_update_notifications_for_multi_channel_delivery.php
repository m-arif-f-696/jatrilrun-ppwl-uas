<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->json('channels')->nullable()->after('message');
        });

        foreach (DB::table('notifications')->select(['id', 'channel'])->cursor() as $notification) {
            $channel = strtolower((string) $notification->channel);
            $channels = $channel === 'all'
                ? ['email', 'in_app', 'push']
                : [$channel];

            DB::table('notifications')
                ->where('id', $notification->id)
                ->update(['channels' => json_encode($channels)]);
        }

        Schema::table('notifications', function (Blueprint $table): void {
            $table->json('channels')->nullable(false)->change();
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropColumn(['channel', 'delivery_status']);
            $table->index(['user_id', 'created_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->enum('channel', ['EMAIL', 'IN_APP', 'PUSH', 'ALL'])
                ->default('IN_APP')
                ->after('message');
            $table->enum('delivery_status', ['PENDING', 'SENT', 'FAILED'])
                ->default('PENDING')
                ->after('channel');
        });

        foreach (DB::table('notifications')->select(['id', 'channels'])->cursor() as $notification) {
            $channels = json_decode((string) $notification->channels, true);
            $channel = is_array($channels) && count($channels) > 1
                ? 'ALL'
                : strtoupper((string) ($channels[0] ?? 'IN_APP'));

            DB::table('notifications')
                ->where('id', $notification->id)
                ->update(['channel' => $channel, 'delivery_status' => 'PENDING']);
        }

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_user_id_created_at_id_index');
            $table->dropColumn('channels');
        });
    }
};
