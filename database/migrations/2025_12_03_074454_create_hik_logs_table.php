<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hik_logs', function (Blueprint $table) {
            $table->id();
            $table->string('person_id')->index(); // ID from Hikvision device
            $table->datetime('authentication_datetime')->index(); // Authentication Date and Time
            $table->date('authentication_date')->index(); // Authentication Date
            $table->time('authentication_time'); // Authentication Time
            $table->enum('direction', ['Enter', 'Exit'])->nullable(); // Direction (Enter/Exit)
            $table->string('device_name')->nullable(); // Device Name
            $table->string('device_serial_no')->nullable(); // Device Serial No.
            $table->timestamps();
            
            // Index for faster queries
            $table->index(['person_id', 'authentication_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hik_logs');
    }
};
