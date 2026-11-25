<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('issue_report_id')->nullable()->constrained('issue_reports')->nullOnDelete();
            $table->string('maintenance_type', 60); // preventive, corrective
            $table->date('scheduled_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 30)->default('pending'); // pending, scheduled, in_progress, completed, cancelled
            $table->text('work_details');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('scheduled_date');
        });

        DB::statement(
            'ALTER TABLE maintenance_records ADD CONSTRAINT chk_maintenance_single_asset CHECK ((equipment_id IS NOT NULL AND vehicle_id IS NULL) OR (equipment_id IS NULL AND vehicle_id IS NOT NULL))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_records');
    }
};
