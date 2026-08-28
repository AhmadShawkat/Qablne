<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('languages', 'source_file_name')) {
            Schema::table('languages', function (Blueprint $table) {
                $table->string('source_file_name')
                    ->default('main.txt')
                    ->after('version');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('languages', 'source_file_name')) {
            Schema::table('languages', function (Blueprint $table) {
                $table->dropColumn('source_file_name');
            });
        }
    }
};
