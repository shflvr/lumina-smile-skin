<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            $table->string('booking_code', 32);

            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('doctor_id');
            $table->unsignedBigInteger('treatment_id')->nullable();

            $table->date('appointment_date');
            $table->time('slot_start_time');
            $table->time('slot_end_time');

            $table->unsignedInteger('queue_number');

            $table->string('room_label', 60)->nullable();
            $table->text('chief_complaint')->nullable();

            $table->enum('status', [
                'pending',
                'confirmed',
                'checked_in',
                'in_consultation',
                'completed',
                'cancelled',
                'no_show',
            ]);

            $table->dateTime('locked_until')->nullable();

            $table->unsignedBigInteger('checked_in_by')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            // Index
            $table->index(
                'checked_in_by',
                'idx_appointments_checked_in_by'
            );

            $table->index(
                ['appointment_date', 'status'],
                'idx_appointments_date_status'
            );

            $table->index('patient_id', 'idx_appointments_patient');
            $table->index('treatment_id', 'idx_appointments_treatment');

            // Unique
            $table->unique('booking_code', 'uq_appointments_booking_code');

            $table->unique(
                ['doctor_id', 'appointment_date', 'slot_start_time', 'queue_number'],
                'uq_appointments_doctor_slot_queue'
            );

            // Foreign keys
            $table->foreign('patient_id', 'fk_appointments_patient')
                ->references('id')
                ->on('patients')
                ->onUpdate('RESTRICT')
                ->onDelete('RESTRICT');

            $table->foreign('doctor_id', 'fk_appointments_doctor')
                ->references('id')
                ->on('doctors')
                ->onUpdate('RESTRICT')
                ->onDelete('RESTRICT');

            $table->foreign('treatment_id', 'fk_appointments_treatment')
                ->references('id')
                ->on('treatments')
                ->onUpdate('RESTRICT')
                ->onDelete('SET NULL');

            $table->foreign('checked_in_by', 'fk_appointments_checked_in_by')
                ->references('id')
                ->on('users')
                ->onUpdate('RESTRICT')
                ->onDelete('SET NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
