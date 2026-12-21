<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('penyewaan', function (Blueprint $table) {
            $table->id('id_sewa');
            $table->foreignId('id_penghuni')
                ->constrained('penghuni', 'id_penghuni')
                ->cascadeOnDelete();
            $table->foreignId('id_kamar')
                ->constrained('kamar', 'id_kamar')
                ->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('jenis_sewa'); // bulanan | tahunan
            $table->decimal('harga_sewa', 12, 2);
            $table->string('status_sewa')->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyewaan');
    }
};