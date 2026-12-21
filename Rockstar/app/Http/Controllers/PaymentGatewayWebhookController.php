<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentGatewayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Wajib verifikasi signature/header webhook sesuai provider Payment Gateway Anda
        $signature = $request->header('X-Signature');
        $expected = hash_hmac('sha256', $request->getContent(), (string) config('services.payment_gateway.webhook_secret'));

        if (! $signature || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $data = $request->validate([
            'kode_invoice' => ['required', 'string'],
            'status' => ['required', 'in:settlement,capture,paid,pending,failed,expired'],
            'paid_at' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            $pembayaran = Pembayaran::where('kode_invoice', $data['kode_invoice'])
                ->lockForUpdate()
                ->first();

            if (! $pembayaran) {
                return;
            }

            if (in_array($data['status'], ['settlement', 'capture', 'paid'], true)) {
                $pembayaran->update([
                    'status_bayar' => 'lunas',
                    'tanggal_bayar' => $data['paid_at'] ?? now(),
                ]);
            } elseif ($data['status'] === 'pending') {
                if ($pembayaran->status_bayar !== 'lunas') {
                    $pembayaran->update(['status_bayar' => 'menunggu']);
                }
            } else {
                if ($pembayaran->status_bayar !== 'lunas') {
                    $pembayaran->update(['status_bayar' => 'gagal']);
                }
            }
        });

        return response()->json(['message' => 'OK']);
    }
}