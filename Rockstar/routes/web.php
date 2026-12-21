<?php

use App\Http\Controllers\Admin\PembayaranAdminController;
use App\Http\Controllers\PaymentGatewayWebhookController;
use App\Http\Controllers\PembayaranPenghuniController;
use Illuminate\Support\Facades\Route;

// Admin (Dashboard, buat tagihan, verifikasi transfer manual)
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pembayaran', [PembayaranAdminController::class, 'index'])->name('pembayaran.index');
    Route::post('/pembayaran', [PembayaranAdminController::class, 'store'])->name('pembayaran.store');
    Route::post('/pembayaran/{pembayaran}/verifikasi', [PembayaranAdminController::class, 'verifikasi'])
        ->name('pembayaran.verifikasi');
});

Route::get('/bayar/{token}', [PembayaranPenghuniController::class, 'show'])->name('bayar.show');
Route::post('/bayar/{token}/metode', [PembayaranPenghuniController::class, 'pilihMetode'])->name('bayar.metode');
Route::post('/bayar/{token}/bukti-transfer', [PembayaranPenghuniController::class, 'uploadBukti'])->name('bayar.bukti');
Route::post('/bayar/{token}/qris', [PembayaranPenghuniController::class, 'buatQris'])->name('bayar.qris');

Route::post('/webhooks/payment-gateway', [PaymentGatewayWebhookController::class, 'handle'])
    ->name('webhooks.payment-gateway');