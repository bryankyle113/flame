<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('in_app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('title', 180);
            $table->text('message');
            $table->string('action_url', 2048);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'source_type', 'source_id'], 'in_app_notif_source_unique');
            $table->index(['user_id', 'read_at'], 'in_app_notif_read_index');
            $table->index(['user_id', 'resolved_at'], 'in_app_notif_resolved_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('in_app_notifications');
    }
};
