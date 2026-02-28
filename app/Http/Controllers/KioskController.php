<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\KategoriMenu;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\StokMenuHarian;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class KioskController extends Controller
{
    /**
     * Welcome / Mode Selection screen
     */
    public function welcome($tableId)
    {
        $meja = Meja::find($tableId);

        if (!$meja) {
            abort(404, 'Table not found.');
        }

        return view('kioskmode.guestwelcome', compact('meja'));
    }

    /**
     * Menu browsing page
     */
    public function menu(Request $request, $tableId)
    {
        $meja = Meja::findOrFail($tableId);
        $jenis = $request->query('jenis', 'dine_in');
        $pax = $request->query('pax', 1);

        $today = Carbon::today()->format('Y-m-d');

        $kategoris = KategoriMenu::with(['menu' => function ($query) use ($today) {
            $query->where('aktif', true)
                ->with(['stokHarian' => function ($q) use ($today) {
                    $q->where('date', $today);
                }]);
        }])->get();

        // 🔥 PINDAHKAN LOGIC DARI BLADE KE SINI
        $menuData = $kategoris->flatMap(function ($k) {
            return $k->menu->map(function ($m) {
                return [
                    'id'    => $m->id,
                    'nama'  => $m->nama_menu,
                    'harga' => $m->harga,
                    'stok' => optional($m->stokHarian->first())->stok ?? 0,
                ];
            });
        })->values();

        return view(
            'kioskmode.menu',
            compact('meja', 'kategoris', 'menuData', 'jenis', 'pax', 'today')
        );
    }

    /**
     * Cart review page
     */
    public function cart(Request $request, $tableId)
    {
        $meja = Meja::findOrFail($tableId);
        return view('kioskmode.cart', compact('meja'));
    }

    /**
     * Store guest order (JSON request from cart page)
     */
    public function storeOrder(Request $request, $tableId)
    {
        $request->validate([
            'jenis_pesanan' => 'required|in:dine_in,take_away',
            'pax'           => 'nullable|integer|min:1|max:10',
            'items'         => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menu,id',
            'items.*.qty'     => 'required|integer|min:1',
            'items.*.notes'   => 'nullable|string',
        ]);

        $meja = Meja::findOrFail($tableId);
        $today = Carbon::today()->format('Y-m-d');

        try {
            $order = DB::transaction(function () use ($request, $meja, $today) {
                // Check stock
                foreach ($request->items as $item) {
                    $stok = StokMenuHarian::where('date', $today)
                        ->where('menu_id', $item['menu_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$stok || $stok->stok < $item['qty']) {
                        $menu = Menu::find($item['menu_id']);
                        throw new \Exception("Stok tidak cukup untuk: " . $menu->nama_menu);
                    }
                }

                // Create order
                $order = Pesanan::create([
                    'meja_id'       => $meja->id,
                    'jenis_pesanan' => $request->jenis_pesanan,
                    'pax'           => $request->pax,
                    'status'        => 'confirmed',
                    'waktu_pesan'   => Carbon::now(),
                ]);

                // Create order items & decrement stock
                foreach ($request->items as $item) {
                    $menu = Menu::find($item['menu_id']);

                    DetailPesanan::create([
                        'pesanan_id'      => $order->id,
                        'menu_id'         => $item['menu_id'],
                        'quantity'        => $item['qty'],
                        'catatan'         => $item['notes'] ?? null,
                        'harga' => $menu->harga,
                    ]);

                    StokMenuHarian::where('date', $today)
                        ->where('menu_id', $item['menu_id'])
                        ->decrement('stok', $item['qty']);
                }

                // Update table status
                $meja->update(['status' => 'booked']);

                return $order;
            });

            return response()->json([
                'message' => 'Order placed successfully',
                'redirect' => url('/kiosk/table/' . $tableId . '/confirmation/' . $order->id),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Order confirmation screen
     */
    public function confirmation($tableId, $orderId)
    {
        $meja = Meja::findOrFail($tableId);
        $order = Pesanan::with('detailPesanan.menu')->findOrFail($orderId);

        return view('kioskmode.confirmation', compact('meja', 'order'));
    }
}
