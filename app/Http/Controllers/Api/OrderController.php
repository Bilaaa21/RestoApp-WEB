<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\StokMenuHarian;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'meja_id'          => 'required|exists:meja,id',
            'jenis_pesanan'    => 'required|in:dine_in,take_away', // ← fix
            'items'            => 'required|array|min:1',
            'items.*.menu_id'  => 'required|exists:menu,id',
            'items.*.qty'      => 'required|integer|min:1',
            'items.*.notes'    => 'nullable|string'
        ]);

        $today = Carbon::today()->format('Y-m-d');

        return DB::transaction(function () use ($request, $today) {
            // Check stock first
            foreach ($request->items as $item) {
                $stok = StokMenuHarian::where('date', $today)
                    ->where('menu_id', $item['menu_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$stok || $stok->stok < $item['qty']) {
                    $menu = Menu::find($item['menu_id']);
                    throw new \Exception("Stok tidak cukup untuk menu: " . $menu->nama_menu);
                }
            }

            // Create Order
            $order = Pesanan::create([
                'meja_id'       => $request->meja_id,
                'jenis_pesanan' => $request->jenis_pesanan,
                'status'        => 'confirmed', // langsung confirmed supaya chef bisa lihat
                'waktu_pesan'   => Carbon::now(),
            ]);

            // Create Order Items and Decrement Stock
            foreach ($request->items as $item) {
                $menu = Menu::find($item['menu_id']);

                DetailPesanan::create([
                    'pesanan_id'       => $order->id,
                    'menu_id'          => $item['menu_id'],
                    'quantity'         => $item['qty'],
                    'catatan'          => $item['notes'] ?? null,
                    'harga' => $menu->harga
                ]);

                // Decrement stock
                StokMenuHarian::where('date', $today)
                    ->where('menu_id', $item['menu_id'])
                    ->decrement('stok', $item['qty']);
            }

            return response()->json([
                'message'  => 'Order placed successfully',
                'order_id' => $order->id
            ], 201);
        });
    }
}
