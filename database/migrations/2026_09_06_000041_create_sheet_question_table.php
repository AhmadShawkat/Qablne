<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sheet_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');

            $table->unique(['sheet_id', 'question_id'], 'uq_sheet_question');
            $table->index(['sheet_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_question');
    }
};
