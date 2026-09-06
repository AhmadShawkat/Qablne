<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Links a graded submission to its contest context, leaving the
        // submissions table itself untouched.
        Schema::create('contest_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contest_problem_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('contest_participants')->cascadeOnDelete();
            $table->timestamp('submitted_at');

            $table->index(['contest_id', 'participant_id']);
            $table->index(['contest_id', 'contest_problem_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_submissions');
    }
};
