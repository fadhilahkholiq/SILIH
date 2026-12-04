<?php

use App\Enums\AssetStatus;
use App\Enums\AssetType;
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
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->enum('asset_type', AssetType::values())->index();
            $table->string('sku', 60)->unique();
            $table->char('qr_token', 36)->unique();
            $table->string('name', 191);
            $table->string('slug', 210)->unique();
            $table->text('description')->nullable();
            $table->text('usage_guide')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_public')->default(true)->index();
            $table->unsignedInteger('total_quantity')->default(1);
            $table->unsignedInteger('available_quantity')->default(1);
            $table->json('custom_attributes')->nullable();
            $table->json('checklist_template')->nullable();
            $table->boolean('requires_approval')->nullable();
            $table->decimal('deposit_amount', 12, 2)->default(0.00);
            $table->enum('status', AssetStatus::values())->default(AssetStatus::Active->value)->index();
            $table->timestamps();
            $table->softDeletes();

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['name', 'description']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
