<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contest_problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            // Display letter within the contest (A, B, C, ... AA ...).
            $table->string('alias', 3);
            $table->unsignedInteger('position');
            $table->unsignedInteger('points')->default(1);

            $table->unique(['contest_id', 'question_id'], 'uq_contest_question');
            $table->unique(['contest_id', 'alias'], 'uq_contest_alias');
            $table->index(['contest_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_problems');
    }
};
