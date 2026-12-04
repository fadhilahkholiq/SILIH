<?php

use App\Enums\ReminderChannel;
use App\Enums\ReminderStatus;
use App\Enums\ReminderType;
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
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->enum('channel', ReminderChannel::values());
            $table->enum('reminder_type', ReminderType::values());
            $table->date('reminder_date');
            $table->enum('status', ReminderStatus::values());
            $table->string('response_excerpt', 255)->nullable();
            $table->timestamp('sent_at');

            $table->unique(['loan_id', 'channel', 'reminder_type', 'reminder_date'], 'reminder_logs_dedup_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
