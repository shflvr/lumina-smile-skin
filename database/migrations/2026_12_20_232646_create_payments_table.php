<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('appointment_id');

            $table->decimal('amount', 12, 2);

            $table->enum('payment_method', [
                'gateway',
                'transfer',
                'cash',
                'qris',
            ]);

            $table->enum('status', [
                'unpaid',
                'pending',
                'paid',
                'refunded',
                'failed',
            ]);

            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index('appointment_id', 'idx_payments_appointment');
            $table->index('status', 'idx_payments_status');
            $table->index('verified_by', 'idx_payments_verified_by');

            $table->unique('appointment_id', 'uq_payments_appointment');

            $table->foreign('appointment_id', 'fk_payments_appointment')
                ->references('id')
                ->on('appointments')
                ->onUpdate('RESTRICT')
                ->onDelete('CASCADE');

            $table->foreign('verified_by', 'fk_payments_verified_by')
                ->references('id')
                ->on('users')
                ->onUpdate('RESTRICT')
                ->onDelete('SET NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
