<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMenuHarian extends Model
{
    protected $table = 'stok_menu_harian';

    protected $fillable = ['date', 'menu_id', 'stok'];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
