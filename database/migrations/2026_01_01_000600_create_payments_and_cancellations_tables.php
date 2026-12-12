<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id('method_id');
            $table->string('method_name', 100)->unique();
            $table->string('provider_name', 120);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->string('receipt_no', 50)->unique();
            $table->dateTime('payment_date')->index();
            $table->decimal('amount', 12, 2);
            $table->string('payment_type', 30);
            $table->string('status', 30)->default('completed')->index();
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->restrictOnDelete();
            $table->foreignId('method_id')->constrained('payment_methods', 'method_id')->restrictOnDelete();
            $table->foreignId('received_by_user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('cancellations', function (Blueprint $table) {
            $table->id('cancel_id');
            $table->dateTime('cancel_date')->index();
            $table->string('cancel_channel', 40);
            $table->string('booking_stage', 40);
            $table->text('reason');
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->foreignId('booking_id')->unique()->constrained('bookings', 'booking_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('reversal_entries', function (Blueprint $table) {
            $table->id('reversal_id');
            $table->dateTime('reversal_date')->index();
            $table->decimal('amount', 12, 2);
            $table->text('reason');
            $table->foreignId('cancel_id')->constrained('cancellations', 'cancel_id')->restrictOnDelete();
            $table->foreignId('payment_id')->constrained('payments', 'payment_id')->restrictOnDelete();
            $table->foreignId('method_id')->constrained('payment_methods', 'method_id')->restrictOnDelete();
            $table->foreignId('approved_by_user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reversal_entries');
        Schema::dropIfExists('cancellations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_methods');
    }
};
