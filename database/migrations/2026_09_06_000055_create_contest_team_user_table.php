<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contest_team_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_captain')->default(false);

            $table->unique(['contest_team_id', 'user_id'], 'uq_contest_team_member');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_team_user');
    }
};
