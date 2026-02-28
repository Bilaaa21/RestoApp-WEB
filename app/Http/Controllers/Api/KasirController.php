<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    /**
     * GET /kasir/orders
     * Ambil semua pesanan yang aktif (belum paid/cancelled)
     */
    public function index()
    {
        $pesanan = Pesanan::with(['meja', 'detailPesanan.menu'])
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->orderByRaw("FIELD(status, 'ready', 'confirmed', 'preparing', 'pending')")
            ->orderBy('waktu_pesan', 'asc')
            ->get()
            ->map(function ($p) {
                return [
                    'id'          => $p->id,
                    'nomor_meja'  => $p->meja->nomor_meja ?? '-',
                    'status'      => $p->status,
                    'jenis_pesanan' => $p->jenis_pesanan,
                    'items_count' => $p->items_count,
                    'total_harga' => $p->total_harga,
                    'created_at'  => $p->created_at,
                    'waktu_pesan' => $p->waktu_pesan,
                ];
            });

        return response()->json($pesanan);
    }

    /**
     * GET /kasir/orders/{id}
     * Detail satu pesanan beserta semua item-nya
     */
    public function show($id)
    {
        $pesanan = Pesanan::with(['meja', 'detailPesanan.menu'])
            ->findOrFail($id);

        $items = $pesanan->detailPesanan->map(function ($detail) {
            return [
                'id'        => $detail->id,
                'menu_id'   => $detail->menu_id,
                'nama_menu' => $detail->menu->nama_menu ?? '-',
                'harga'     => $detail->menu->harga ?? 0,
                'jumlah'    => $detail->quantity,
                'catatan'   => $detail->catatan,
            ];
        });

        return response()->json([
            'id'            => $pesanan->id,
            'nomor_meja'    => $pesanan->meja->nomor_meja ?? '-',
            'status'        => $pesanan->status,
            'jenis_pesanan' => $pesanan->jenis_pesanan,
            'items'         => $items,
            'total_harga'   => $pesanan->total_harga,
            'created_at'    => $pesanan->created_at,
            'waktu_pesan'   => $pesanan->waktu_pesan,
        ]);
    }

    /**
     * POST /kasir/orders/{id}/payment
     * Proses pembayaran — ubah status jadi 'paid'
     */
    public function processPayment(Request $request, $id)
    {
        $request->validate([
            'metode_pembayaran' => 'required|in:cash,qris',
            'jumlah_bayar'      => 'required|numeric|min:0',
            'total_harga'       => 'required|numeric|min:0',
            'kembalian'         => 'nullable|numeric',
        ]);

        $pesanan = Pesanan::with('detailPesanan.menu')->findOrFail($id);

        // Pastikan pesanan belum dibayar
        if ($pesanan->status === 'paid') {
            return response()->json([
                'message' => 'Pesanan ini sudah dibayar.'
            ], 422);
        }

        if ($pesanan->status === 'cancelled') {
            return response()->json([
                'message' => 'Pesanan ini sudah dibatalkan.'
            ], 422);
        }

        // Validasi jumlah bayar cukup untuk cash
        if ($request->metode_pembayaran === 'cash') {
            $totalServer = $pesanan->total_harga;
            $tax = round($totalServer * 0.1);
            $grandTotal = $totalServer + $tax;

            if ($request->jumlah_bayar < $grandTotal) {
                return response()->json([
                    'message' => 'Jumlah bayar kurang dari total tagihan.'
                ], 422);
            }
        }

        DB::transaction(function () use ($pesanan, $request) {
            $pesanan->update(['status' => 'paid']);

            // Opsional: simpan ke tabel pembayaran jika ada
            // Pembayaran::create([...]);
        });

        return response()->json([
            'message'           => 'Pembayaran berhasil diproses.',
            'pesanan_id'        => $pesanan->id,
            'status'            => 'paid',
            'metode_pembayaran' => $request->metode_pembayaran,
            'jumlah_bayar'      => $request->jumlah_bayar,
            'kembalian'         => $request->kembalian ?? 0,
        ]);
    }
}
