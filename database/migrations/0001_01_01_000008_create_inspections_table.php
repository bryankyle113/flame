<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->restrictOnDelete();
            $table->date('scheduled_date');
            $table->date('inspection_date')->nullable();
            $table->string('result', 50)->nullable(); // e.g. passed, needs_attention, failed
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('scheduled_date');
            $table->index('inspection_date');
        });

        DB::statement(
            'ALTER TABLE inspections ADD CONSTRAINT chk_inspections_single_asset CHECK ((equipment_id IS NOT NULL AND vehicle_id IS NULL) OR (equipment_id IS NULL AND vehicle_id IS NOT NULL))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
