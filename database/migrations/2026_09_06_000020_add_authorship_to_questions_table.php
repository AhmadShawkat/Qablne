<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Coach-authored problems can be kept private (only the author/admin
            // see them) or published to the public library. Existing rows default
            // to public. created_by already exists (nullable FK to users).
            $table->string('visibility')->default('public')->after('difficulty');
            // Optional link to where the problem was taken from (e.g. Codeforces).
            $table->string('source_url', 500)->nullable()->after('visibility');

            // Supports the library predicate: (visibility = public OR created_by = me).
            $table->index(['visibility', 'created_by'], 'questions_visibility_created_by_index');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_visibility_created_by_index');
            $table->dropColumn(['visibility', 'source_url']);
        });
    }
};
