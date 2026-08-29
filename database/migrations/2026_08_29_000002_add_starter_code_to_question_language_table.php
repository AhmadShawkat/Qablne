<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_language', function (Blueprint $table) {
            $table->text('starter_code')->nullable()->after('driver_code');
        });
    }

    public function down(): void
    {
        Schema::table('question_language', function (Blueprint $table) {
            $table->dropColumn('starter_code');
        });
    }
};
