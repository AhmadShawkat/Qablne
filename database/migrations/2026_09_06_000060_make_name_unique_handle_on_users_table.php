<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // `name` is now the single public handle used everywhere (groups,
            // contests, lookups): unique, and editable only during the yearly
            // Jan 1–2 window. `name_changed_at` records the last rename — null
            // means never changed since registration — so the window can be
            // enforced once per calendar year.
            $table->timestamp('name_changed_at')->nullable()->after('name');
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn('name_changed_at');
        });
    }
};
