<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PembayaranPenghuniController extends Controller
{
    public function show(string $token): View
    {
        $pembayaran = Pembayaran::with(['penyewaan.penghuni', 'penyewaan.kamar'])
            ->where('token_link', $token)
            ->firstOrFail();

        $paymentUrl = route('bayar.show', $pembayaran->token_link);
        $qrisPayload = Cache::get("qris:{$pembayaran->kode_invoice}");

        return view('bayar.show', compact('pembayaran', 'paymentUrl', 'qrisPayload'));
    }

    public function pilihMetode(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'metode_bayar' => ['required', 'in:transfer_manual,qris'],
        ]);

        $pembayaran = Pembayaran::where('token_link', $token)->firstOrFail();

        if ($pembayaran->status_bayar === 'lunas') {
            return back()->with('info', 'Tagihan ini sudah lunas.');
        }

        $pembayaran->update([
            'metode_bayar' => $validated['metode_bayar'],
        ]);

        return back()->with('success', 'Metode pembayaran diperbarui.');
    }

    public function uploadBukti(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'bukti_transfer' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $pembayaran = Pembayaran::where('token_link', $token)->firstOrFail();

        $path = $validated['bukti_transfer']->store("bukti-transfer/{$pembayaran->id_pembayaran}", 'local');

        $pembayaran->update([
            'metode_bayar' => 'transfer_manual',
            'bukti_transfer' => $path,
            'status_bayar' => 'menunggu_verifikasi',
            'tanggal_bayar' => now(),
        ]);

        return back()->with('success', 'Bukti transfer berhasil diunggah. Menunggu pemeriksaan admin.');
    }

    public function buatQris(string $token): RedirectResponse
    {
        $pembayaran = Pembayaran::where('token_link', $token)->firstOrFail();

        // Ganti bagian ini dengan pemanggilan API Payment Gateway (Midtrans/Xendit/dll.)
        $qrisString = "QRIS|{$pembayaran->kode_invoice}|{$pembayaran->jumlah_bayar}";
        Cache::put("qris:{$pembayaran->kode_invoice}", $qrisString, now()->addHours(24));

        $pembayaran->update([
            'metode_bayar' => 'qris',
            'status_bayar' => 'menunggu_pembayaran',
        ]);

        return back()->with('success', 'Transaksi QRIS dibuat. Silakan scan QR Code untuk membayar.');
    }
}