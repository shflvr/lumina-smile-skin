<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('actor_id')->nullable();

            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);

            $table->string('note', 255)->nullable();

            // Tabel asli hanya memiliki created_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index('actor_id', 'idx_logs_actor');
            $table->index('appointment_id', 'idx_logs_appointment');

            $table->foreign('appointment_id', 'fk_logs_appointment')
                ->references('id')
                ->on('appointments')
                ->onUpdate('RESTRICT')
                ->onDelete('CASCADE');

            $table->foreign('actor_id', 'fk_logs_actor')
                ->references('id')
                ->on('users')
                ->onUpdate('RESTRICT')
                ->onDelete('SET NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_logs');
    }
};
