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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')
                ->constrained('providers')
                ->restrictOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');

            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed', 'no_show'])->default('pending');

            $table->string('meeting_link')->nullable();
            $table->text('notes')->nullable();

            $table->decimal('price_at_booking', 10, 2);
            $table->char('currency', 3)->default('USD');
            $table->boolean('payment_confirmed')->default(false);

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_note')->nullable();

            $table->timestamps();

            $table->index(
                ['provider_id', 'starts_at', 'ends_at', 'status'],
                'appointments_provider_window_index'
            );

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
