<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            // unique() enforces exactly one tutorial per question.
            $table->foreignId('question_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();
            $table->longText('body');
            // A list of {url, title?} objects for embedded videos.
            $table->json('video_urls')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
