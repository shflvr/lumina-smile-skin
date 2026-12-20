<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_notes', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('doctor_id');

            $table->text('diagnosis_summary')->nullable();
            $table->text('prescription_note')->nullable();

            $table->date('follow_up_date')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index('doctor_id', 'idx_notes_doctor');

            $table->unique(
                'appointment_id',
                'uq_notes_appointment'
            );

            $table->foreign('appointment_id', 'fk_notes_appointment')
                ->references('id')
                ->on('appointments')
                ->onUpdate('RESTRICT')
                ->onDelete('CASCADE');

            $table->foreign('doctor_id', 'fk_notes_doctor')
                ->references('id')
                ->on('doctors')
                ->onUpdate('RESTRICT')
                ->onDelete('RESTRICT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_notes');
    }
};
