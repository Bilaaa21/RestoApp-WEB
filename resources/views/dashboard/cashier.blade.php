@extends('layouts.app')
@section('title', 'Cashier Dashboard')
@section('page-title', 'Cashier — Payments')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Orders List --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-800">Active Orders</h3>
            <span class="text-xs text-slate-400" id="last-updated">Auto-refreshing...</span>
        </div>
        <div class="space-y-3" id="orders-list">
            <div class="text-center py-12 text-slate-400">Loading...</div>
        </div>
    </div>

    {{-- Payment Panel --}}
    <div>
        <h3 class="text-lg font-semibold text-slate-800 mb-4">Payment Details</h3>
        <div id="payment-panel" class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="text-center py-12 text-slate-400">
                <svg class="w-12 h-12 mx-auto mb-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"/>
                </svg>
                <p>Select an order to process payment</p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let selectedOrderId = null;

function loadOrders() {
    fetch("{{ route('cashier.orders.data') }}")
        .then(r => r.json())
        .then(orders => {
            const container = document.getElementById('orders-list');
            if (orders.length === 0) {
                container.innerHTML = '<div class="text-center py-12 text-slate-400 bg-white rounded-xl border border-slate-200">No active orders</div>';
                return;
            }

            container.innerHTML = orders.map(order => {
                const statusColors = {
                    'ready': 'bg-emerald-100 text-emerald-700',
                    'confirmed': 'bg-blue-100 text-blue-700',
                    'preparing': 'bg-amber-100 text-amber-700',
                    'pending': 'bg-yellow-100 text-yellow-700',
                };

                return `
                <div onclick="selectOrder(${order.id})" class="bg-white rounded-xl border-2 p-4 cursor-pointer hover:shadow-md transition ${selectedOrderId === order.id ? 'border-indigo-500 shadow-md' : 'border-slate-200'}">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-800">#${order.id}</span>
                            <span class="text-sm text-slate-500">Table ${order.nomor_meja}</span>
                        </div>
                        <span class="text-xs font-medium px-2 py-1 rounded-full ${statusColors[order.status] || 'bg-slate-100 text-slate-700'}">${order.status}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-500">${order.items_count} items · ${order.waktu_pesan}</span>
                        <span class="font-bold text-indigo-600">Rp ${parseInt(order.total_harga).toLocaleString('id-ID')}</span>
                    </div>
                </div>`;
            }).join('');

            document.getElementById('last-updated').textContent = 'Updated ' + new Date().toLocaleTimeString();
        });
}

function selectOrder(id) {
    selectedOrderId = id;
    loadOrders(); // Refresh to update selection

    fetch(`{{ url('/cashier/orders') }}/${id}`)
        .then(r => r.json())
        .then(order => {
            const subtotal = parseInt(order.total_harga);
            const tax = Math.round(subtotal * 0.1);
            const grandTotal = subtotal + tax;

            const panel = document.getElementById('payment-panel');
            panel.innerHTML = `
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="font-bold text-slate-800">Order #${order.id}</h4>
                        <span class="text-sm text-slate-500">Table ${order.nomor_meja}</span>
                    </div>
                    <p class="text-xs text-slate-400">${order.waktu_pesan} · ${order.jenis_pesanan.replace('_',' ')}</p>
                </div>

                <div class="space-y-2 mb-6">
                    ${order.items.map(item => `
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex-1">
                                <span class="text-slate-700">${item.jumlah}x ${item.nama_menu}</span>
                                ${item.catatan ? `<p class="text-xs text-amber-600 italic">${item.catatan}</p>` : ''}
                            </div>
                            <span class="text-slate-600 font-medium">Rp ${item.subtotal.toLocaleString('id-ID')}</span>
                        </div>
                    `).join('')}
                </div>

                <div class="border-t border-slate-200 pt-4 space-y-2 mb-6">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="text-slate-700">Rp ${subtotal.toLocaleString('id-ID')}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Tax (10%)</span>
                        <span class="text-slate-700">Rp ${tax.toLocaleString('id-ID')}</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold">
                        <span class="text-slate-800">Grand Total</span>
                        <span class="text-indigo-600">Rp ${grandTotal.toLocaleString('id-ID')}</span>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-600 mb-1">Payment Method</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button onclick="setMethod('cash')" id="btn-cash" class="py-2 rounded-lg border-2 border-indigo-500 bg-indigo-50 text-indigo-700 text-sm font-medium transition">Cash</button>
                            <button onclick="setMethod('qris')" id="btn-qris" class="py-2 rounded-lg border-2 border-slate-200 text-slate-600 text-sm font-medium transition hover:border-slate-300">QRIS</button>
                        </div>
                    </div>

                    <div id="cash-input">
                        <label class="block text-sm font-medium text-slate-600 mb-1">Amount Paid</label>
                        <input type="number" id="jumlah-bayar" value="${grandTotal}" min="0"
                            oninput="calcChange(${grandTotal})"
                            class="w-full border border-slate-300 rounded-lg px-4 py-3 text-lg font-bold text-right focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                        <div class="flex justify-between mt-2 text-sm">
                            <span class="text-slate-500">Change</span>
                            <span class="font-bold text-emerald-600" id="change-amount">Rp 0</span>
                        </div>
                    </div>

                    <button onclick="processPayment(${order.id}, ${grandTotal})" id="pay-btn"
                        class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition">
                        Process Payment
                    </button>
                </div>
            `;
        });
}

let payMethod = 'cash';

function setMethod(method) {
    payMethod = method;
    document.getElementById('btn-cash').className = method === 'cash'
        ? 'py-2 rounded-lg border-2 border-indigo-500 bg-indigo-50 text-indigo-700 text-sm font-medium transition'
        : 'py-2 rounded-lg border-2 border-slate-200 text-slate-600 text-sm font-medium transition hover:border-slate-300';
    document.getElementById('btn-qris').className = method === 'qris'
        ? 'py-2 rounded-lg border-2 border-indigo-500 bg-indigo-50 text-indigo-700 text-sm font-medium transition'
        : 'py-2 rounded-lg border-2 border-slate-200 text-slate-600 text-sm font-medium transition hover:border-slate-300';

    document.getElementById('cash-input').style.display = method === 'cash' ? 'block' : 'none';
}

function calcChange(grandTotal) {
    const paid = parseInt(document.getElementById('jumlah-bayar').value) || 0;
    const change = Math.max(0, paid - grandTotal);
    document.getElementById('change-amount').textContent = 'Rp ' + change.toLocaleString('id-ID');
}

function processPayment(orderId, grandTotal) {
    const btn = document.getElementById('pay-btn');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    const jumlahBayar = payMethod === 'cash'
        ? parseInt(document.getElementById('jumlah-bayar').value) || 0
        : grandTotal;

    fetch(`{{ url('/cashier/orders') }}/${orderId}/pay`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({
            metode_pembayaran: payMethod,
            jumlah_bayar: jumlahBayar
        })
    })
    .then(async r => {
        const data = await r.json();
        if (!r.ok) throw new Error(data.message);
        return data;
    })
    .then(data => {
        // Show success
        const panel = document.getElementById('payment-panel');
        panel.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 rounded-full bg-emerald-100 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Payment Successful!</h3>
                <p class="text-slate-500">Grand Total: Rp ${data.grand_total.toLocaleString('id-ID')}</p>
                ${data.kembalian > 0 ? `<p class="text-emerald-600 font-bold mt-1">Change: Rp ${data.kembalian.toLocaleString('id-ID')}</p>` : ''}
            </div>
        `;
        selectedOrderId = null;
        loadOrders();
    })
    .catch(err => {
        alert('Error: ' + err.message);
        btn.disabled = false;
        btn.textContent = 'Process Payment';
    });
}

// Init
loadOrders();
setInterval(loadOrders, 10000);
</script>
@endsection
