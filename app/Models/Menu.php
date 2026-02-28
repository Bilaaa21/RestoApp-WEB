<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';

    protected $fillable = ['kategori_id', 'nama_menu', 'harga', 'aktif'];

    public function kategori()
    {
        return $this->belongsTo(KategoriMenu::class, 'kategori_id');
    }

    public function stokHarian()
    {
        return $this->hasMany(StokMenuHarian::class);
    }
}

