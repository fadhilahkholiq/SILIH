<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lending_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->unique()->constrained('categories')->cascadeOnDelete();
            $table->unsignedInteger('max_active_items')->default(5);
            $table->unsignedInteger('max_loan_days')->default(7);
            $table->unsignedTinyInteger('max_renewals')->default(1);
            $table->unsignedTinyInteger('grace_period_days')->default(1);
            $table->unsignedInteger('auto_suspend_overdue_days')->nullable();
            $table->boolean('require_bast')->default(false);
            $table->boolean('require_deposit')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lending_policies');
    }
};
