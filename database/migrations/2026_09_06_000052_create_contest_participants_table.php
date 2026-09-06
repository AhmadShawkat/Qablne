<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contest_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            // Individual participants use user_id; team participants (7C) use
            // team_id (its FK constraint is added in the teams migration).
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('type')->default('individual');
            // Per-participant virtual clock start (7D); null for real participation.
            $table->timestamp('virtual_started_at')->nullable();
            $table->timestamps();

            $table->unique(['contest_id', 'user_id'], 'uq_contest_user');
            $table->index(['contest_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_participants');
    }
};
