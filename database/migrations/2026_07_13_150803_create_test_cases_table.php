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
        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();

            // Foreign key to questions table (BIGINT UNSIGNED)
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();

            // cp/oop: stdin passed to runner
            $table->text('input')->nullable();

            // cp/oop: exact/trimmed stdout expected
            $table->text('expected_output')->nullable();

            // sql only: expected row set in JSON format
            $table->json('expected_result')->nullable();

            // TRUE = shown on problem page, FALSE = hidden grading case
            $table->boolean('is_sample')->default(false);

            // SQL schema includes created_at only (no updated_at)
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('test_cases');
    }
};
