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
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->foreignId('question_id')->constrained()->cascadeOnDelete();

            // Submission Details
            $table->string('language', 30);
            $table->mediumText('source_code');

            // Status Enum
            $table->enum('status', [
                'pending',
                'running',
                'accepted',
                'wrong_answer',
                'compile_error',
                'runtime_error',
                'tle',
                'mle',
            ])->default('pending');

            // Optional pointer to the test case that caused failure
            $table->foreignId('failed_test_case_id')->nullable()->constrained('test_cases')->nullOnDelete();

            // Execution metrics & logs
            $table->unsignedInteger('time_ms')->nullable();
            $table->unsignedInteger('memory_kb')->nullable();
            $table->text('stderr')->nullable();

            // SQL schema includes created_at only (no updated_at)
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
