<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('in_app_notifications', function (Blueprint $table) {
            $table->dropUnique('in_app_notif_source_unique');
            $table->string('event_key', 120)->default('legacy')->after('source_id');
        });

        DB::table('in_app_notifications')->whereNull('read_at')->update([
            'read_at' => now(),
        ]);

        Schema::table('in_app_notifications', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'source_type', 'source_id', 'event_key'],
                'in_app_notif_event_unique'
            );
        });
    }

    public function down(): void
    {
        $hasDuplicateEvents = DB::table('in_app_notifications')
            ->select('user_id', 'source_type', 'source_id')
            ->groupBy('user_id', 'source_type', 'source_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateEvents) {
            throw new RuntimeException(
                'Cannot roll back event notifications while multiple events exist for the same recipient and source.'
            );
        }

        Schema::table('in_app_notifications', function (Blueprint $table) {
            $table->dropUnique('in_app_notif_event_unique');
            $table->dropColumn('event_key');
            $table->unique(['user_id', 'source_type', 'source_id'], 'in_app_notif_source_unique');
        });
    }
};
