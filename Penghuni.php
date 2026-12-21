<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penghuni extends Model
{
    protected $table = 'penghuni';
    protected $primaryKey = 'id_penghuni';

    protected $fillable = [
        'nama_penghuni',
        'no_telepon',
        'email',
        'alamat',
    ];

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'id_penghuni', 'id_penghuni');
    }
}