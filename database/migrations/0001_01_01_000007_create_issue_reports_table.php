<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issue_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('severity', 30)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('report_status', 30)->default('submitted'); // submitted, under_review, approved, rejected
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();

            $table->index('report_status');
            $table->index('submitted_at');
        });

        DB::statement(
            'ALTER TABLE issue_reports ADD CONSTRAINT chk_issue_reports_single_asset CHECK ((equipment_id IS NOT NULL AND vehicle_id IS NULL) OR (equipment_id IS NULL AND vehicle_id IS NOT NULL))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_reports');
    }
};
