<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id('room_type_id');
            $table->string('type_name', 100)->unique();
            $table->unsignedInteger('capacity');
            $table->timestamps();
        });

        Schema::create('room_statuses', function (Blueprint $table) {
            $table->id('status_id');
            $table->string('status_name', 100);
            $table->string('status_code', 40)->unique();
            $table->string('color', 20);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id('room_id');
            $table->string('room_number', 20)->unique();
            $table->integer('floor')->index();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->foreignId('room_type_id')->constrained('room_types', 'room_type_id')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('room_statuses', 'status_id')->restrictOnDelete();
            $table->foreignId('managed_by_user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id('season_id');
            $table->string('season_name', 120);
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->string('price_type', 40)->default('seasonal');
            $table->timestamps();
        });

        Schema::create('room_season_prices', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained('rooms', 'room_id')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('seasons', 'season_id')->cascadeOnDelete();
            $table->decimal('seasonal_price', 10, 2);
            $table->timestamps();
            $table->primary(['room_id', 'season_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_season_prices');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_statuses');
        Schema::dropIfExists('room_types');
    }
};
