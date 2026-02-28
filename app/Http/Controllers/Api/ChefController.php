<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Menu;
use App\Models\KategoriMenu;
use App\Models\StokMenuHarian;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ChefController extends Controller
{
    /**
     * GET /chef/orders
     * Ambil order yang perlu dimasak (confirmed & preparing)
     * Tampilkan juga yang ready supaya chef tahu statusnya
     */
    public function orders()
    {
        $pesanan = Pesanan::with(['meja', 'detailPesanan.menu'])
            ->whereIn('status', ['confirmed', 'preparing', 'ready'])
            ->orderByRaw("FIELD(status, 'confirmed', 'preparing', 'ready')")
            ->orderBy('waktu_pesan', 'asc')
            ->get()
            ->map(function ($p) {
                return [
                    'id'         => $p->id,
                    'nomor_meja' => $p->meja->nomor_meja ?? '-',
                    'status'     => $p->status,
                    'waktu_pesan'=> $p->waktu_pesan,
                    'created_at' => $p->created_at,
                    'items'      => $p->detailPesanan->map(function ($detail) {
                        return [
                            'id'        => $detail->id,
                            'nama_menu' => $detail->menu->nama_menu ?? '-',
                            'jumlah'    => $detail->quantity,
                            'catatan'   => $detail->catatan,
                        ];
                    }),
                ];
            });

        return response()->json($pesanan);
    }

    /**
     * PATCH /chef/orders/{id}/status
     * Update status order: confirmed → preparing → ready
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:preparing,ready'
        ]);

        $pesanan = Pesanan::findOrFail($id);

        // Validasi transisi status yang diperbolehkan
        $allowedTransitions = [
            'confirmed' => 'preparing',
            'preparing' => 'ready',
        ];

        if (!isset($allowedTransitions[$pesanan->status])) {
            return response()->json([
                'message' => 'Status order tidak dapat diubah lagi.'
            ], 422);
        }

        if ($allowedTransitions[$pesanan->status] !== $request->status) {
            return response()->json([
                'message' => "Tidak bisa langsung ke status '{$request->status}' dari '{$pesanan->status}'."
            ], 422);
        }

        $pesanan->update(['status' => $request->status]);

        return response()->json([
            'message' => 'Status berhasil diperbarui.',
            'id'      => $pesanan->id,
            'status'  => $pesanan->status,
        ]);
    }

    /**
     * GET /chef/menus-stock
     * Ambil semua menu aktif beserta stok hari ini
     */
    public function menusWithStock()
    {
        $today = Carbon::today()->format('Y-m-d');

        $kategoris = KategoriMenu::with(['menu' => function ($query) use ($today) {
            $query->where('aktif', true)
                  ->with(['stokHarian' => function ($q) use ($today) {
                      $q->where('date', $today);
                  }]);
        }])->get();

        $data = $kategoris->map(function ($kategori) {
            return [
                'id'            => $kategori->id,
                'nama_kategori' => $kategori->nama_kategori,
                'menus'         => $kategori->menu->map(function ($menu) {
                    return [
                        'id'           => $menu->id,
                        'nama_menu'    => $menu->nama_menu,
                        'harga'        => $menu->harga,
                        'stok_hari_ini'=> $menu->stokHarian->first()?->stok ?? 0,
                    ];
                }),
            ];
        });

        return response()->json($data);
    }

    /**
     * POST /chef/stock/bulk
     * Simpan stok semua menu sekaligus (bulk update)
     */
    public function bulkUpdateStock(Request $request)
    {
        $request->validate([
            'items'           => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menu,id',
            'items.*.stok'    => 'required|integer|min:0',
        ]);

        $today = Carbon::today()->format('Y-m-d');

        foreach ($request->items as $item) {
            StokMenuHarian::updateOrCreate(
                [
                    'date'    => $today,
                    'menu_id' => $item['menu_id'],
                ],
                [
                    'stok' => $item['stok'],
                ]
            );
        }

        return response()->json([
            'message' => 'Stok berhasil diperbarui.',
            'date'    => $today,
            'updated' => count($request->items),
        ]);
    }
}
