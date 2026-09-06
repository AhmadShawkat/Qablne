<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contests', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            // ICPC scoreboard freeze window (minutes before ends_at); 0 = no freeze.
            $table->unsignedInteger('freeze_minutes')->default(0);
            $table->boolean('allow_virtual')->default(false);
            $table->boolean('is_team_based')->default(false);
            // Penalty minutes added per rejected attempt on a solved problem.
            $table->unsignedInteger('penalty_per_wrong')->default(20);
            $table->string('status')->default('draft')->index();
            $table->timestamps();

            $table->index('starts_at');
            $table->index('ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contests');
    }
};
