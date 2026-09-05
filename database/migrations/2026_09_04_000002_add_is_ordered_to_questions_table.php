<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // SQL only: when true, the student's result rows must match the
            // expected row set in exact order (for ORDER BY problems). Ignored
            // for cp/oop.
            $table->boolean('is_ordered')->default(false)->after('schema_sql');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('is_ordered');
        });
    }
};
