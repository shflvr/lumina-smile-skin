<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('specialization_id');

            $table->string('license_number', 60);
            $table->string('default_room', 60)->nullable();

            $table->decimal('consultation_fee', 12, 2)->default(0);
            $table->text('bio')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index(
                'specialization_id',
                'idx_doctors_specialization'
            );

            $table->unique('license_number', 'uq_doctors_license');
            $table->unique('user_id', 'uq_doctors_user');

            $table->foreign('user_id', 'fk_doctors_user')
                ->references('id')
                ->on('users')
                ->onUpdate('RESTRICT')
                ->onDelete('CASCADE');

            $table->foreign('specialization_id', 'fk_doctors_specialization')
                ->references('id')
                ->on('specializations')
                ->onUpdate('RESTRICT')
                ->onDelete('RESTRICT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
