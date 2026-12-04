<?php

use App\Enums\LoanItemStatus;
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
        Schema::create('loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('asset_unit_id')->nullable()->constrained('asset_units')->restrictOnDelete();
            $table->foreignId('parent_kit_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->unsignedInteger('quantity_loaned')->default(1);
            $table->unsignedInteger('quantity_returned')->default(0);
            $table->enum('status', LoanItemStatus::values())->default(LoanItemStatus::Loaned->value);
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->enum('condition_out', UnitCondition::checkoutValues())->default(UnitCondition::Good->value);
            $table->enum('condition_in', UnitCondition::values())->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status', 'due_at']);
            $table->index(['asset_unit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};
