<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->string('invite_token', 64)->nullable()->unique()->after('join_policy');
        });

        DB::table('groups')->orderBy('id')->eachById(function (object $group): void {
            DB::table('groups')->where('id', $group->id)->update([
                'invite_token' => Str::random(48),
                'join_policy' => $group->visibility === 'private'
                    ? 'approval_required'
                    : 'open',
            ]);
        });

        Schema::table('group_members', function (Blueprint $table) {
            $table->string('type')->default('join_request')->index()->after('status');
            $table->foreignId('invited_by')->nullable()->after('type')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn('type');
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique('groups_invite_token_unique');
            $table->dropColumn('invite_token');
        });
    }
};
