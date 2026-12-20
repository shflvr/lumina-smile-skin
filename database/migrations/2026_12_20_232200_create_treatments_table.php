<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('specialization_id');

            $table->string('name', 140);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->decimal('base_price', 12, 2)->default(0);
            $table->boolean('requires_dp')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index(
                'specialization_id',
                'idx_treatments_specialization'
            );

            $table->foreign(
                'specialization_id',
                'fk_treatments_specialization'
            )
                ->references('id')
                ->on('specializations')
                ->onUpdate('RESTRICT')
                ->onDelete('RESTRICT');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatments');
    }
};
