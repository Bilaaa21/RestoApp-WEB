<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pesanan;
use App\Models\KategoriMenu;
use App\Models\StokMenuHarian;
use Carbon\Carbon;

class ChefWebController extends Controller
{
    private function checkChef()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user->isChef() && !$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index()
    {
        $this->checkChef();
        return view('dashboard.chef');
    }

    /**
     * JSON endpoint: incoming orders (for polling)
     */
    public function ordersData()
    {
        $this->checkChef();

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
                    'waktu_pesan'=> $p->waktu_pesan?->format('H:i'),
                    'items'      => $p->detailPesanan->map(function ($d) {
                        return [
                            'nama_menu' => $d->menu->nama_menu ?? '-',
                            'jumlah'    => $d->quantity,
                            'catatan'   => $d->catatan,
                        ];
                    }),
                ];
            });

        return response()->json($pesanan);
    }

    /**
     * Update order status: confirmed → preparing → ready
     */
    public function updateStatus(Request $request, $id)
    {
        $this->checkChef();

        $request->validate(['status' => 'required|in:preparing,ready']);
        $pesanan = Pesanan::findOrFail($id);

        $allowed = [
            'confirmed' => 'preparing',
            'preparing' => 'ready',
        ];

        if (!isset($allowed[$pesanan->status]) || $allowed[$pesanan->status] !== $request->status) {
            return response()->json(['message' => 'Invalid status transition.'], 422);
        }

        $pesanan->update(['status' => $request->status]);
        return response()->json(['message' => 'Status updated.', 'status' => $pesanan->status]);
    }

    /**
     * JSON endpoint: menu stock data
     */
    public function stockData()
    {
        $this->checkChef();
        $today = Carbon::today()->format('Y-m-d');

        $kategoris = KategoriMenu::with(['menu' => function ($q) use ($today) {
            $q->where('aktif', true)->with(['stokHarian' => function ($sq) use ($today) {
                $sq->where('date', $today);
            }]);
        }])->get();

        $data = $kategoris->map(function ($k) {
            return [
                'id'            => $k->id,
                'nama_kategori' => $k->nama_kategori,
                'menus'         => $k->menu->map(function ($m) {
                    return [
                        'id'           => $m->id,
                        'nama_menu'    => $m->nama_menu,
                        'stok_hari_ini'=> $m->stokHarian->first()?->stok ?? 0,
                    ];
                }),
            ];
        });

        return response()->json($data);
    }

    /**
     * Bulk save daily stock
     */
    public function saveStock(Request $request)
    {
        $this->checkChef();
        $request->validate([
            'items'           => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menu,id',
            'items.*.stok'    => 'required|integer|min:0',
        ]);

        $today = Carbon::today()->format('Y-m-d');

        foreach ($request->items as $item) {
            StokMenuHarian::updateOrCreate(
                ['date' => $today, 'menu_id' => $item['menu_id']],
                ['stok' => $item['stok']]
            );
        }

        return response()->json(['message' => 'Stock saved successfully.']);
    }
}
