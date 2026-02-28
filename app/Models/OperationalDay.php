<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationalDay extends Model
{
    protected $table = 'operational_days';

    protected $fillable = ['tanggal', 'status'];

    public function stokMenuHarian()
    {
        return $this->hasMany(StokMenuHarian::class);
    }

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class);
    }
}

