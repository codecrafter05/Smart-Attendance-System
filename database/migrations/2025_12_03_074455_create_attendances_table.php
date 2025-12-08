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
        if (Schema::hasTable('attendances')) {
            Schema::drop('attendances');
        }
        
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('date')->index();
            $table->datetime('check_in')->nullable(); // First event of the day
            $table->datetime('check_out')->nullable(); // Last event of the day
            $table->integer('working_hours_minutes')->default(0); // Total working hours in minutes
            $table->integer('late_minutes')->default(0); // Late arrival minutes
            $table->integer('early_leave_minutes')->default(0); // Early leave minutes
            $table->enum('status', ['present', 'late', 'early_leave', 'missing_checkout', 'absent'])->default('present');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Unique constraint: one attendance record per employee per day
            $table->unique(['employee_id', 'date']);
            $table->index(['date', 'status']);
        });
        
        // Add foreign key constraint after employees table is created
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
