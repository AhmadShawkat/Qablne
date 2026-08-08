<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();

            $table->string('piston_language', 30);
            $table->string('display_name', 30);
            $table->string('version', 30);
            $table->string('source_file_name');

            $table->enum('applicable_to', ['cp','oop','both']);
            $table->boolean('is_active')->default(true);

            $table->unique(['piston_language', 'version']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
