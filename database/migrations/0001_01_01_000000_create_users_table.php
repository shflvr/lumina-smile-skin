<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 150);
            $table->string('phone', 30)->nullable();
            $table->string('password_hash', 255);

            $table->enum('role', [
                'patient',
                'receptionist',
                'doctor',
            ])->default('patient');

            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->unique('email', 'uq_users_email');
            $table->unique('phone', 'uq_users_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
