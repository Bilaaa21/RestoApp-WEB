<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'meja_id',
        'jenis_pesanan',
        'pax',
        'status',
        'ditangani_oleh',
        'waktu_pesan',
    ];

    protected $casts = [
        'waktu_pesan' => 'datetime',
    ];

    public function meja()
    {
        return $this->belongsTo(Meja::class);
    }

    public function petugas()
    {
        return $this->belongsTo(Karyawan::class, 'ditangani_oleh');
    }

    // Nama asli
    public function detail()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    // Alias — dipakai ChefController & KasirController
    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function pembayaran()
    {
        return $this->hasOne(Payment::class);
    }

    // Accessor total harga (dipakai KasirController)
    public function getTotalHargaAttribute(): int
    {
        return $this->detailPesanan->sum(function ($detail) {
            return ($detail->harga ?? $detail->menu->harga ?? 0) * $detail->quantity;
        });
    }

    // Accessor jumlah item (dipakai KasirController)
    public function getItemsCountAttribute(): int
    {
        return $this->detailPesanan->sum('quantity');
    }
}
