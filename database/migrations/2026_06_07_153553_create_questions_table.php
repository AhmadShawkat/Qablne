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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();

            $table->string('title', 255);
            $table->enum('question_type', ['cp', 'oop', 'sql'])->default('cp');
            $table->text('statement');

            $table->json('allowed_languages')->nullable();
            $table->text('driver_code')->nullable();
            $table->text('schema_sql')->nullable();

            $table->unsignedInteger('time_limit_ms')->default(3000)->nullable();
            $table->unsignedInteger('memory_limit_mb')->default(256)->nullable();
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
