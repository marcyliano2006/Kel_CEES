<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    protected $table = 'kamar';
    protected $primaryKey = 'id_kamar';

    protected $fillable = [
        'nomor_kamar',
        'tipe_kamar',
        'harga_bulanan',
        'harga_tahunan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_bulanan' => 'decimal:2',
            'harga_tahunan' => 'decimal:2',
        ];
    }

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'id_kamar', 'id_kamar');
    }
}