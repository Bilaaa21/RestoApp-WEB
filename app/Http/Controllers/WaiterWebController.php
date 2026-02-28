<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Meja;
use App\Models\Pesanan;

class WaiterWebController extends Controller
{
    private function checkWaiter()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user->isWaiter() && !$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }
    }

    public function index()
    {
        $this->checkWaiter();
        return view('dashboard.waiter');
    }

    /**
     * JSON endpoint: table status data for polling
     */
    public function tablesData()
    {
        $this->checkWaiter();

        $tables = Meja::all()->map(function ($meja) {
            // Get latest active order for this table
            $activeOrder = Pesanan::where('meja_id', $meja->id)
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->latest('waktu_pesan')
                ->first();

            $status = 'available';
            $orderInfo = null;

            if ($activeOrder) {
                switch ($activeOrder->status) {
                    case 'pending':
                    case 'confirmed':
                        $status = 'ordering';
                        break;
                    case 'preparing':
                        $status = 'ordering';
                        break;
                    case 'ready':
                        $status = 'served';
                        break;
                }

                $orderInfo = [
                    'id'     => $activeOrder->id,
                    'status' => $activeOrder->status,
                    'waktu'  => $activeOrder->waktu_pesan?->format('H:i'),
                    'items'  => $activeOrder->items_count,
                ];
            }

            return [
                'id'         => $meja->id,
                'nomor_meja' => $meja->nomor_meja,
                'status'     => $status,
                'meja_status'=> $meja->status,
                'order'      => $orderInfo,
            ];
        });

        return response()->json($tables);
    }

    /**
     * Reset table session
     */
    public function resetTable(Request $request, $id)
    {
        $this->checkWaiter();

        $meja = Meja::findOrFail($id);
        $meja->update(['status' => 'available']);

        // Cancel any non-paid orders for this table
        Pesanan::where('meja_id', $id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Table reset successfully.']);
    }
}
