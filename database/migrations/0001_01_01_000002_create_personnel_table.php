<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('badge_number', 50)->nullable()->unique();
            $table->string('rank_or_position', 100)->nullable();
            $table->string('contact_number', 50)->nullable();
            $table->string('availability_status', 50)->default('available');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('full_name');
            $table->index('availability_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel');
    }
};
