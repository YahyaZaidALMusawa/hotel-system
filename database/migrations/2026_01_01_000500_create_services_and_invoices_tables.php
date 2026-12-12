<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $table) {
            $table->id('service_type_id');
            $table->string('service_name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('service_invoices', function (Blueprint $table) {
            $table->id('service_inv_id');
            $table->string('external_inv_no', 80);
            $table->date('invoice_date')->index();
            $table->decimal('amount', 10, 2);
            $table->boolean('is_settled')->default(false)->index();
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->foreignId('service_type_id')->constrained('service_types', 'service_type_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id('invoice_id');
            $table->string('invoice_no', 50)->unique();
            $table->date('issue_date')->index();
            $table->decimal('room_charges', 12, 2);
            $table->decimal('services_total', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->foreignId('booking_id')->unique()->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('service_invoices');
        Schema::dropIfExists('service_types');
    }
};
