<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Pesanan;
use App\Models\Payment;
use Carbon\Carbon;

class CashierWebController extends Controller
{
    private function checkCashier()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user->isCashier() && !$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index()
    {
        $this->checkCashier();
        return view('dashboard.cashier');
    }

    /**
     * JSON endpoint: active orders for polling
     */
    public function ordersData()
    {
        $this->checkCashier();

        $pesanan = Pesanan::with(['meja', 'detailPesanan.menu'])
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->orderByRaw("FIELD(status, 'ready', 'confirmed', 'preparing', 'pending')")
            ->orderBy('waktu_pesan', 'asc')
            ->get()
            ->map(function ($p) {
                return [
                    'id'            => $p->id,
                    'nomor_meja'    => $p->meja->nomor_meja ?? '-',
                    'status'        => $p->status,
                    'jenis_pesanan' => $p->jenis_pesanan,
                    'items_count'   => $p->items_count,
                    'total_harga'   => $p->total_harga,
                    'waktu_pesan'   => $p->waktu_pesan?->format('H:i'),
                ];
            });

        return response()->json($pesanan);
    }

    /**
     * JSON endpoint: single order detail
     */
    public function orderDetail($id)
    {
        $this->checkCashier();

        $pesanan = Pesanan::with(['meja', 'detailPesanan.menu'])->findOrFail($id);

        $items = $pesanan->detailPesanan->map(function ($d) {
            return [
                'nama_menu' => $d->menu->nama_menu ?? '-',
                'harga'     => $d->menu->harga ?? 0,
                'jumlah'    => $d->quantity,
                'catatan'   => $d->catatan,
                'subtotal'  => ($d->menu->harga ?? 0) * $d->quantity,
            ];
        });

        return response()->json([
            'id'            => $pesanan->id,
            'nomor_meja'    => $pesanan->meja->nomor_meja ?? '-',
            'status'        => $pesanan->status,
            'jenis_pesanan' => $pesanan->jenis_pesanan,
            'items'         => $items,
            'total_harga'   => $pesanan->total_harga,
            'waktu_pesan'   => $pesanan->waktu_pesan?->format('d M Y H:i'),
        ]);
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, $id)
    {
        $this->checkCashier();

        $request->validate([
            'metode_pembayaran' => 'required|in:cash,qris',
            'jumlah_bayar'      => 'required|numeric|min:0',
        ]);

        $pesanan = Pesanan::with('detailPesanan.menu')->findOrFail($id);

        if ($pesanan->status === 'paid') {
            return response()->json(['message' => 'Order already paid.'], 422);
        }
        if ($pesanan->status === 'cancelled') {
            return response()->json(['message' => 'Order was cancelled.'], 422);
        }

        $totalHarga = $pesanan->total_harga;
        $tax = round($totalHarga * 0.1);
        $grandTotal = $totalHarga + $tax;

        if ($request->metode_pembayaran === 'cash' && $request->jumlah_bayar < $grandTotal) {
            return response()->json(['message' => 'Insufficient payment amount.'], 422);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $karyawan = $user->karyawan;

        DB::transaction(function () use ($pesanan, $request, $grandTotal, $karyawan) {
            $pesanan->update(['status' => 'paid']);

            Payment::create([
                'pesanan_id'        => $pesanan->id,
                'karyawan_id'       => $karyawan->id,
                'metode_pembayaran' => $request->metode_pembayaran,
                'total_bayar'       => $grandTotal,
                'waktu_bayar'       => Carbon::now(),
            ]);
        });

        $kembalian = $request->metode_pembayaran === 'cash'
            ? max(0, $request->jumlah_bayar - $grandTotal)
            : 0;

        return response()->json([
            'message'    => 'Payment successful.',
            'kembalian'  => $kembalian,
            'grand_total'=> $grandTotal,
        ]);
    }
}
