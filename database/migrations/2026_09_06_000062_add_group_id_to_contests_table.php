<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            $table->unsignedBigInteger('group_id')->nullable()->after('created_by')->index();
        });

        // SQLite (tests) cannot add a foreign key via ALTER TABLE, so the
        // constraint is applied only where the driver supports it; the relation
        // works regardless. Deleting a group nulls the association (see the
        // service-level guard that blocks deleting a non-empty group).
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('contests', function (Blueprint $table) {
                $table->foreign('group_id')->references('id')->on('groups')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('contests', function (Blueprint $table) {
                $table->dropForeign(['group_id']);
            });
        }

        Schema::table('contests', function (Blueprint $table) {
            $table->dropColumn('group_id');
        });
    }
};
