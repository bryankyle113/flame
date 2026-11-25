<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('category', 100)->nullable();
            $table->string('unit', 40);
            $table->unsignedInteger('current_balance')->default(0);
            $table->unsignedInteger('reorder_threshold')->default(0);
            $table->boolean('is_archived')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('is_archived');
        });

        Schema::create('supply_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supply_id')->constrained('supplies')->restrictOnDelete();
            $table->string('transaction_type', 20); // stock_in, stock_out
            $table->unsignedInteger('quantity');
            $table->timestamp('transaction_date');
            $table->string('reference_or_remarks', 255)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['supply_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_transactions');
        Schema::dropIfExists('supplies');
    }
};
