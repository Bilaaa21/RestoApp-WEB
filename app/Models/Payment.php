<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payment';

    protected $fillable = [
        'pesanan_id',
        'karyawan_id',
        'metode_pembayaran',
        'total_bayar',
        'waktu_bayar'
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function kasir()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}

