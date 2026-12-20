<?php

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banquet_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->enum('provider', PaymentProvider::values());
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NPR');
            $table->enum('status', PaymentStatus::values())
                ->default(PaymentStatus::Initiated->value)
                ->index();
            $table->string('transaction_uuid')->nullable()->unique();
            $table->string('provider_transaction_id')->nullable();
            $table->string('provider_pidx')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['banquet_id', 'status']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
