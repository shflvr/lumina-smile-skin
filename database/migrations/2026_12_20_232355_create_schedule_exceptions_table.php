<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('doctor_id');
            $table->date('exception_date');

            $table->enum('type', ['off', 'modified']);

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->string('reason', 255)->nullable();

            // Tabel asli hanya memiliki created_at.
            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['doctor_id', 'exception_date'],
                'uq_exception_doctor_date'
            );

            $table->foreign('doctor_id', 'fk_exceptions_doctor')
                ->references('id')
                ->on('doctors')
                ->onUpdate('RESTRICT')
                ->onDelete('CASCADE');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
