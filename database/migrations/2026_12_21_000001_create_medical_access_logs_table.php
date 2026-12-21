<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak audit akses data pasien: siapa membuka profil / riwayat siapa, kapan, dari IP mana,
     * dan apakah yang dibuka berisi data medis atau hanya data administratif.
     * Tabel ini hanya DITAMBAH (tidak pernah di-update) dan tidak menyimpan isi rekam medis.
     */
    public function up(): void
    {
        Schema::create('medical_access_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->string('action', 40);               // view_profile | view_history
            $table->string('scope', 20);                // medical | administrative
            $table->boolean('granted')->default(true);  // false = percobaan akses yang ditolak
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['patient_id', 'created_at'], 'idx_mal_patient_time');
            $table->index(['user_id', 'created_at'], 'idx_mal_user_time');
            $table->foreign('user_id', 'fk_mal_user')
                ->references('id')->on('users')
                ->onUpdate('RESTRICT')->onDelete('SET NULL');
            $table->foreign('patient_id', 'fk_mal_patient')
                ->references('id')->on('patients')
                ->onUpdate('RESTRICT')->onDelete('SET NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_access_logs');
    }
};
