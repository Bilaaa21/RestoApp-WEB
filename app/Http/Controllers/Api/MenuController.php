<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Menu;
use App\Models\KategoriMenu;
use App\Models\StokMenuHarian;
use Carbon\Carbon;

class MenuController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->format('Y-m-d');

        $kategoris = KategoriMenu::with(['menu' => function ($query) use ($today) {
            $query->where('aktif', true)
                  ->with(['stokHarian' => function ($q) use ($today) {
                      $q->where('date', $today);
                  }]);
        }])->get();

        // Transform data to include stock logic directly
        $data = $kategoris->map(function ($kategori) {
            return [
                'id' => $kategori->id,
                'nama' => $kategori->nama_kategori,
                'menus' => $kategori->menu->map(function ($menu) {
                    $stok = $menu->stokHarian->first() ? $menu->stokHarian->first()->stok : 0;
                    return [
                        'id' => $menu->id,
                        'nama' => $menu->nama_menu,
                        'harga' => $menu->harga,
                        'stok' => $stok,
                        'tersedia' => $stok > 0
                    ];
                })
            ];
        });

        return response()->json($data);
    }

    // Update stock for chef
    public function updateStock(Request $request) 
    {
        $request->validate([
            'menu_id' => 'required|exists:menu,id',
            'stok' => 'required|integer|min:0'
        ]);

        $today = Carbon::today()->format('Y-m-d');

        $stok = StokMenuHarian::updateOrCreate(
            ['date' => $today, 'menu_id' => $request->menu_id],
            ['stok' => $request->stok]
        );

        return response()->json(['message' => 'Stock updated', 'data' => $stok]);
    }

    // Get all menus (for staff/owner management)
    public function getAllMenus()
    {
        $menus = Menu::with(['kategori'])->get()->map(function ($menu) {
            return [
                'id' => $menu->id,
                'nama_menu' => $menu->nama_menu,
                'kategori_id' => $menu->kategori_id,
                'kategori_nama' => $menu->kategori->nama_kategori,
                'harga' => $menu->harga,
                'aktif' => $menu->aktif
            ];
        });

        return response()->json($menus);
    }

    // Create new menu
    public function store(Request $request)
    {
        $request->validate([
            'kategori_id' => 'required|exists:kategori_menu,id',
            'nama_menu' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'aktif' => 'boolean'
        ]);

        $menu = Menu::create([
            'kategori_id' => $request->kategori_id,
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'aktif' => $request->aktif ?? true
        ]);

        return response()->json($menu->load('kategori'), 201);
    }

    // Update menu
    public function update(Request $request, $id)
    {
        $request->validate([
            'kategori_id' => 'required|exists:kategori_menu,id',
            'nama_menu' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'aktif' => 'boolean'
        ]);

        $menu = Menu::findOrFail($id);
        $menu->update([
            'kategori_id' => $request->kategori_id,
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'aktif' => $request->aktif ?? $menu->aktif
        ]);

        return response()->json($menu->load('kategori'));
    }

    // Delete menu
    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->delete();
        return response()->json(['message' => 'Menu deleted successfully']);
    }
}

