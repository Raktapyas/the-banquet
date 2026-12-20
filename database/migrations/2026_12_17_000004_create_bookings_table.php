<?php

use App\Enums\BookingStatus;
use App\Enums\TimeSlot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique();
            $table->foreignId('banquet_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('package_name');
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('customer_email')->nullable();
            $table->date('event_date')->index();
            $table->enum('time_slot', TimeSlot::values());
            $table->unsignedInteger('guest_count');
            $table->decimal('package_rate', 10, 2);
            $table->decimal('hall_charge', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->enum('status', BookingStatus::values())
                ->default(BookingStatus::PendingPayment->value)
                ->index();
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['banquet_id', 'event_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
