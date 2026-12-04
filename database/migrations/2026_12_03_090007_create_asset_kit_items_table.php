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
        Schema::create('asset_kit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kit_asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('component_asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('component_unit_id')->nullable()->constrained('asset_units')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['kit_asset_id', 'component_asset_id', 'component_unit_id'], 'asset_kit_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_kit_items');
    }
};
