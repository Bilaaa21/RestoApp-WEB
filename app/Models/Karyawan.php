<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Karyawan extends Model
{
    protected $table = 'karyawan';

    protected $fillable = ['nama', 'role', 'aktif'];

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'ditangani_oleh');
    }

    public function pembayaran()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relasi ke akun user (nullable)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

