<?php

use App\Enums\TimeSlot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banquet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('event_date');
            $table->enum('time_slot', TimeSlot::values());
            $table->timestamps();

            // The active reservation ledger: one holder per venue, date, and slot.
            $table->unique(['banquet_id', 'event_date', 'time_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
