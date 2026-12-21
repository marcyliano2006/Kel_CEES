<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Penyewaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PembayaranAdminController extends Controller
{
    public function index(): View
    {
        $penyewaanBelumBayar = Penyewaan::with(['penghuni', 'kamar'])
            ->where('status_sewa', 'aktif')
            ->whereDoesntHave('pembayaran', function ($q) {
                $q->where('status_bayar', 'lunas');
            })
            ->get();

        $pembayaran = Pembayaran::with(['penyewaan.penghuni', 'penyewaan.kamar', 'adminVerifikasi'])
            ->latest('id_pembayaran')
            ->paginate(15);

        return view('admin.pembayaran.index', compact('penyewaanBelumBayar', 'pembayaran'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_sewa' => ['required', 'exists:penyewaan,id_sewa'],
            'periode_tagihan' => ['required', 'date'],
            'jumlah_bayar' => ['required', 'numeric', 'min:1'],
        ]);

        $pembayaran = Pembayaran::create([
            'id_sewa' => $validated['id_sewa'],
            'kode_invoice' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'periode_tagihan' => $validated['periode_tagihan'],
            'jumlah_bayar' => $validated['jumlah_bayar'],
            'metode_bayar' => 'belum_dipilih',
            'status_bayar' => 'menunggu_pembayaran',
            'token_link' => Str::random(48),
        ]);

        return back()->with('success', "Tagihan {$pembayaran->kode_invoice} berhasil dibuat.");
    }

    public function verifikasi(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:valid,tidak_valid'],
        ]);

        if ($validated['keputusan'] === 'valid') {
            $pembayaran->update([
                'status_bayar' => 'lunas',
                'id_admin_verifikasi' => $request->user()->id,
                'tanggal_bayar' => $pembayaran->tanggal_bayar ?? now(),
            ]);

            return back()->with('success', 'Pembayaran diverifikasi dan status menjadi LUNAS.');
        }

        $pembayaran->update([
            'status_bayar' => 'ditolak',
            'id_admin_verifikasi' => $request->user()->id,
        ]);

        return back()->with('warning', 'Bukti transfer ditolak.');
    }
}