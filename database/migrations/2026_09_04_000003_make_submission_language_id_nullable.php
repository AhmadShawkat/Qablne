<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQL submissions have no language (the query runs in an in-app SQLite),
     * so language_id must allow null. Drop the FK, relax the column, re-add the
     * FK (still restrict-on-delete) — mirrors the authoritative migration.
     */
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropForeign(['language_id']);
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->unsignedBigInteger('language_id')->nullable()->change();
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->foreign('language_id')
                ->references('id')
                ->on('languages')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Forward-only: reverting to NOT NULL would break existing SQL submissions.
    }
};
