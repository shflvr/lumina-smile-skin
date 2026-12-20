
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->nullable();

            $table->string('full_name', 120);
            $table->date('birth_date')->nullable();

            $table->enum('gender', [
                'male',
                'female',
            ])->nullable();

            $table->string('phone', 30);
            $table->string('medical_record_no', 40);

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index('phone', 'idx_patients_phone');
            $table->unique('medical_record_no', 'uq_patients_mrn');
            $table->unique('user_id', 'uq_patients_user');

            $table->foreign('user_id', 'fk_patients_user')
                ->references('id')
                ->on('users')
                ->onUpdate('RESTRICT')
                ->onDelete('SET NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
