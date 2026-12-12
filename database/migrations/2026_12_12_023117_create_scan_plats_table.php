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
        Schema::create('scan_plats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksis')->restrictOnDelete();
            $table->enum('status', ['masuk', 'keluar'])->default('masuk');
            $table->string('foto_path');
            $table->string('plat_terbaca', 15)->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->boolean('dikoreksi_manual')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scan_plats');
    }
};
