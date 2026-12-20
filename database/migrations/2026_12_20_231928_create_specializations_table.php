<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specializations', function (Blueprint $table) {
            $table->id();

            $table->enum('unit', [
                'dental',
                'skin',
            ]);

            $table->string('name', 120);
            $table->text('description')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index('unit', 'idx_specializations_unit');
            $table->unique('name', 'uq_specializations_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specializations');
    }
};
