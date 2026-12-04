<?php

use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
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
        Schema::create('asset_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('unit_code', 60)->unique();
            $table->char('qr_token', 36)->unique();
            $table->string('serial_number', 100)->nullable()->index();
            $table->enum('condition', UnitCondition::values())->default(UnitCondition::Good->value);
            $table->enum('status', UnitStatus::values())->default(UnitStatus::Available->value);
            $table->date('acquired_at')->nullable();
            $table->json('custom_attributes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asset_id', 'status']);
            $table->index('location_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_units');
    }
};
