<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_extensions', function (Blueprint $table) {
            $table->id('extension_id');
            $table->date('extension_date');
            $table->date('new_check_out');
            $table->unsignedInteger('extra_nights');
            $table->foreignId('booking_room_id')->constrained('booking_rooms', 'booking_room_id')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('room_transfers', function (Blueprint $table) {
            $table->id('transfer_id');
            $table->date('transfer_date');
            $table->string('reason', 255);
            $table->decimal('price_difference', 10, 2)->default(0);
            $table->foreignId('booking_room_id')->constrained('booking_rooms', 'booking_room_id')->cascadeOnDelete();
            $table->foreignId('to_room_id')->constrained('rooms', 'room_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id('inspection_id');
            $table->dateTime('inspection_date');
            $table->boolean('has_damage')->default(false);
            $table->decimal('damage_cost', 10, 2)->default(0);
            $table->foreignId('booking_room_id')->unique()->constrained('booking_rooms', 'booking_room_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('room_transfers');
        Schema::dropIfExists('stay_extensions');
    }
};
