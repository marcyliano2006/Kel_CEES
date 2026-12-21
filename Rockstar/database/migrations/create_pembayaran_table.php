<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('id_sewa')
                ->constrained('penyewaan', 'id_sewa')
                ->cascadeOnDelete();
            $table->foreignId('id_admin_verifikasi')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();
            $table->string('kode_invoice')->unique();
            $table->date('periode_tagihan');
            $table->decimal('jumlah_bayar', 12, 2);
            $table->string('metode_bayar');
            $table->string('status_bayar')->default('pending');
            $table->string('token_link')->unique();
            $table->string('bukti_transfer')->nullable();
            $table->dateTime('tanggal_bayar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};