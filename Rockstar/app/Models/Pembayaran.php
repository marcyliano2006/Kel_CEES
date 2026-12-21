<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_sewa',
        'id_admin_verifikasi',
        'kode_invoice',
        'periode_tagihan',
        'jumlah_bayar',
        'metode_bayar',
        'status_bayar',
        'token_link',
        'bukti_transfer',
        'tanggal_bayar',
    ];

    protected function casts(): array
    {
        return [
            'periode_tagihan' => 'date',
            'jumlah_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class, 'id_sewa', 'id_sewa');
    }

    public function adminVerifikasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin_verifikasi', 'id');
    }
}