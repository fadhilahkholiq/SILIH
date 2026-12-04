<?php

use App\Enums\LoanStatus;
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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 50)->unique();
            $table->foreignId('borrower_id')->constrained('borrowers')->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->unique()->constrained('reservations')->nullOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', LoanStatus::values())->default(LoanStatus::Active->value);
            $table->timestamp('loaned_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->unsignedTinyInteger('renewal_count')->default(0);
            $table->text('purpose')->nullable();
            $table->string('bast_pdf_path', 255)->nullable();
            $table->string('borrower_signature_path', 255)->nullable();
            $table->string('operator_signature_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
            $table->index(['borrower_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
