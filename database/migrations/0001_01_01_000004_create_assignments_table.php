<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('shift_or_schedule', 150)->nullable();
            $table->date('assigned_at');
            $table->date('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['personnel_id', 'assigned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
