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
        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('member_code', 50)->nullable()->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 30)->index();
            $table->string('email', 191)->nullable()->index();
            $table->string('organization_unit', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('identity_type', 30)->nullable();
            $table->string('identity_number', 60)->nullable();
            $table->boolean('is_suspended')->default(false)->index();
            $table->timestamp('suspended_until')->nullable();
            $table->string('suspension_reason', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrowers');
    }
};
