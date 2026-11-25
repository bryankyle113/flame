<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code', 60)->unique();
            $table->string('name', 150);
            $table->string('plate_number', 40)->nullable()->unique();
            $table->string('vehicle_type', 100);
            $table->string('condition_status', 50)->default('good');
            $table->string('availability_status', 50)->default('available');
            $table->unsignedInteger('inspection_interval_days')->nullable();
            $table->date('next_inspection_due')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('next_inspection_due');
            $table->index('is_archived');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
