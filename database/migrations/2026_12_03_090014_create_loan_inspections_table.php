<?php

use App\Enums\InspectionPhase;
use App\Enums\UnitCondition;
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
        Schema::create('loan_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_item_id')->constrained('loan_items')->cascadeOnDelete();
            $table->enum('phase', InspectionPhase::values());
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->json('checklist_results')->nullable();
            $table->enum('condition', UnitCondition::values());
            $table->text('notes')->nullable();
            $table->timestamp('inspected_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_inspections');
    }
};
