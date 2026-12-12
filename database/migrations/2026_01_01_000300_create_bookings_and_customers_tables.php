<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id('customer_id');
            $table->string('full_name', 150)->index();
            $table->string('phone', 30)->index();
            $table->string('nationality', 80);
            $table->string('id_number', 60)->index();
            $table->string('id_type', 50);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id('booking_id');
            $table->date('booking_date')->index();
            $table->string('booking_status', 40)->index();
            $table->text('special_requests')->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->foreignId('customer_id')->constrained('customers', 'customer_id')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('companions', function (Blueprint $table) {
            $table->id('companion_id');
            $table->string('full_name', 150);
            $table->string('id_number', 60);
            $table->string('relation', 60);
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('booking_rooms', function (Blueprint $table) {
            $table->id('booking_room_id');
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms', 'room_id')->restrictOnDelete();
            $table->date('check_in_date')->index();
            $table->date('check_out_date')->index();
            $table->decimal('nightly_price', 10, 2);
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id('contract_id');
            $table->string('contract_no', 50)->unique();
            $table->date('contract_date');
            $table->boolean('is_signed')->default(false);
            $table->foreignId('booking_id')->unique()->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->dateTime('notification_date')->index();
            $table->text('notification_content');
            $table->string('channel', 30);
            $table->string('delivery_status', 30)->index();
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('booking_rooms');
        Schema::dropIfExists('companions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
    }
};
