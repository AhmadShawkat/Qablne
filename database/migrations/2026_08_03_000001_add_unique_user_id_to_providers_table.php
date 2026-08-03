<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateUsers = DB::table('providers')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateUsers) {
            throw new RuntimeException(
                'Cannot enforce one provider profile per user while duplicate provider records exist.'
            );
        }

        Schema::table('providers', function (Blueprint $table) {
            $table->unique('user_id', 'providers_user_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->dropUnique('providers_user_id_unique');
        });
    }
};
