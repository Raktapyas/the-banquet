<?php

use App\Enums\TimeSlot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropUnique(['booking_id']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('full_day')->default(false)->after('time_slot');
            $table->enum('time_slot', TimeSlot::values())->nullable()->change();
        });

        // Existing rows stored event dates as datetimes; normalize to plain dates so
        // availability lookups and the (banquet_id, event_date, time_slot) unique index agree.
        DB::table('bookings')->update(['event_date' => DB::raw('date(event_date)')]);
        DB::table('booking_slots')->update(['event_date' => DB::raw('date(event_date)')]);
    }

    public function down(): void
    {
        DB::table('bookings')->whereNull('time_slot')->update(['time_slot' => TimeSlot::Day->value]);

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('full_day');
            $table->enum('time_slot', TimeSlot::values())->nullable(false)->change();
        });

        Schema::table('booking_slots', function (Blueprint $table) {
            $table->unique('booking_id');
        });
    }
};
