<?php

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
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
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('asset_unit_id')->nullable()->constrained('asset_units')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('type', MaintenanceType::values());
            $table->enum('status', MaintenanceStatus::values())->default(MaintenanceStatus::Scheduled->value);
            $table->text('description');
            $table->string('vendor_name', 150)->nullable();
            $table->decimal('cost', 12, 2)->default(0.00);
            $table->date('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->date('next_maintenance_at')->nullable()->index();
            $table->foreignId('logged_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['asset_unit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
