@extends('layouts.app')
@section('title', 'Reports')
@section('page-title', 'Sales Reports')

@section('content')
{{-- Period Selector --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <form method="GET" action="{{ route('owner.reports') }}" class="flex items-center gap-4 flex-wrap">
        <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-slate-600">Period:</label>
            <select name="period" onchange="toggleDateInput(this.value)" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                <option value="daily" {{ $period == 'daily' ? 'selected' : '' }}>Daily</option>
                <option value="monthly" {{ $period == 'monthly' ? 'selected' : '' }}>Monthly</option>
            </select>
        </div>
        <div id="date-input">
            <input type="date" name="date" value="{{ $date }}" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div id="month-input" class="hidden">
            <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">Apply</button>
    </form>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <p class="text-sm text-slate-500 mb-1">Total Revenue</p>
        <p class="text-2xl font-bold text-slate-800">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <p class="text-sm text-slate-500 mb-1">Total Orders</p>
        <p class="text-2xl font-bold text-slate-800">{{ $totalOrders }}</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <p class="text-sm text-slate-500 mb-1">Paid Orders</p>
        <p class="text-2xl font-bold text-emerald-600">{{ $paidOrders }}</p>
    </div>
</div>

{{-- Orders Table --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h3 class="text-lg font-semibold text-slate-800">Order History</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Order #</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Table</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Type</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Status</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Items</th>
                    <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Total</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Time</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($orders as $order)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-6 py-4 text-sm font-medium text-slate-800">#{{ $order->id }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $order->meja->nomor_meja ?? '-' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600 capitalize">{{ str_replace('_', ' ', $order->jenis_pesanan) }}</td>
                    <td class="px-6 py-4 text-sm">
                        @php
                        $statusColors = [
                            'pending' => 'bg-yellow-50 text-yellow-700',
                            'confirmed' => 'bg-blue-50 text-blue-700',
                            'preparing' => 'bg-amber-50 text-amber-700',
                            'ready' => 'bg-emerald-50 text-emerald-700',
                            'paid' => 'bg-green-50 text-green-700',
                            'cancelled' => 'bg-red-50 text-red-700',
                        ];
                        @endphp
                        <span class="{{ $statusColors[$order->status] ?? 'bg-slate-50 text-slate-700' }} px-2 py-1 rounded-md text-xs font-medium capitalize">{{ $order->status }}</span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $order->detailPesanan->sum('quantity') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-800 text-right font-medium">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $order->waktu_pesan?->format('H:i') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-slate-400">No orders found for this period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleDateInput(period) {
    document.getElementById('date-input').classList.toggle('hidden', period !== 'daily');
    document.getElementById('month-input').classList.toggle('hidden', period !== 'monthly');
}
// Init
toggleDateInput('{{ $period }}');
</script>
@endsection
