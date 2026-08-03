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
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('country_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('phone_number', 20)->nullable()->unique();
            $table->string('headline', 160)->nullable();

            $table->decimal('hour_price', 10, 2);

            $table->char('currency', 3)->default('USD');
            $table->string('timezone', 64)->default('UTC');

            $table->unsignedTinyInteger('years_experience')->nullable();

            $table->boolean('is_active')->default(true);

            $table->index('is_active');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('providers');
    }
};
