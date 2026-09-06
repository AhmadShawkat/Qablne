<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contest_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['contest_id', 'name'], 'uq_contest_team_name');
        });

        // Now that contest_teams exists, wire the participant's team_id FK (the
        // nullable column was created in the participants migration). SQLite —
        // used in tests — cannot add a foreign key via ALTER TABLE, so the
        // constraint is applied only where the driver supports it; the relation
        // itself works regardless.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('contest_participants', function (Blueprint $table) {
                $table->foreign('team_id')->references('id')->on('contest_teams')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('contest_participants', function (Blueprint $table) {
                $table->dropForeign(['team_id']);
            });
        }

        Schema::dropIfExists('contest_teams');
    }
};
