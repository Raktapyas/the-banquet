<?php

use App\Enums\BanquetStatus;
use App\Enums\District;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banquets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('area')->nullable();
            $table->enum('district', District::values())->index();
            $table->unsignedInteger('capacity');
            $table->string('price_range')->nullable();
            $table->decimal('hall_charge', 12, 2)->default(0);
            $table->string('phone')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('map_url')->nullable();
            $table->string('place_id')->nullable()->index();
            $table->enum('status', BanquetStatus::values())
                ->default(BanquetStatus::Pending->value)
                ->index();
            $table->text('description')->nullable();
            $table->json('amenities')->nullable();
            $table->string('cover_image')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banquets');
    }
};
