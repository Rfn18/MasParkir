<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kendaraan_id')->constrained('kendaraans')->restrictOnDelete();
            $table->foreignId('area_parkir_id')->constrained('area_parkirs')->restrictOnDelete();
            $table->foreignId('tarif_id')->constrained('tarifs')->restrictOnDelete();
            $table->foreignId('user_masuk_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_keluar_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('waktu_masuk');
            $table->dateTime('waktu_keluar')->nullable();
            $table->integer('durasi')->nullable();
            $table->decimal('biaya_per_jam', 10, 2);
            $table->decimal('biaya_total', 10, 2)->nullable();
            $table->enum('status', ['masuk', 'keluar'])->default('masuk');
            $table->timestamps();

            $table->index(['kendaraan_id', 'status']);
            $table->index('waktu_masuk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
