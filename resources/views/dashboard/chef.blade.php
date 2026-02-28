@extends('layouts.app')
@section('title', 'Chef Dashboard')
@section('page-title', 'Kitchen — Orders & Stock')

@section('styles')
<style>
    .order-card { transition: all 0.3s ease; }
    .status-confirmed { border-left: 4px solid #f59e0b; }
    .status-preparing { border-left: 4px solid #3b82f6; }
    .status-ready { border-left: 4px solid #10b981; }
</style>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Orders Board (2 columns) --}}
    <div class="lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-800">Incoming Orders</h3>
            <span class="text-xs text-slate-400" id="last-updated">Auto-refreshing...</span>
        </div>
        <div class="space-y-3" id="orders-container">
            <div class="text-center py-12 text-slate-400">Loading orders...</div>
        </div>
    </div>

    {{-- Stock Management --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-800">Daily Stock</h3>
            <button onclick="saveAllStock()" id="save-stock-btn" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                Save All
            </button>
        </div>
        <div class="space-y-3" id="stock-container">
            <div class="text-center py-12 text-slate-400">Loading stock data...</div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

// ─── Load Orders ────────────────────────────────────────────
function loadOrders() {
    fetch("{{ route('chef.orders.data') }}")
        .then(r => r.json())
        .then(orders => {
            const container = document.getElementById('orders-container');
            if (orders.length === 0) {
                container.innerHTML = '<div class="text-center py-12 text-slate-400 bg-white rounded-xl border border-slate-200"><p>No active orders</p></div>';
                return;
            }

            container.innerHTML = orders.map(order => `
                <div class="order-card bg-white rounded-xl border border-slate-200 p-5 status-${order.status}">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <span class="text-lg font-bold text-slate-800">Table ${order.nomor_meja}</span>
                            <span class="text-xs font-medium px-2 py-1 rounded-full ${getStatusBadge(order.status)}">${order.status}</span>
                        </div>
                        <span class="text-sm text-slate-400">${order.waktu_pesan}</span>
                    </div>

                    <ul class="space-y-1 mb-4">
                        ${order.items.map(item => `
                            <li class="flex items-start gap-2 text-sm">
                                <span class="font-semibold text-slate-700">${item.jumlah}x</span>
                                <span class="text-slate-600">${item.nama_menu}</span>
                                ${item.catatan ? `<span class="text-xs text-amber-600 italic ml-auto">"${item.catatan}"</span>` : ''}
                            </li>
                        `).join('')}
                    </ul>

                    <div class="flex gap-2">
                        ${order.status === 'confirmed' ? `
                            <button onclick="updateOrderStatus(${order.id}, 'preparing')" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                ▶ Start Preparing
                            </button>
                        ` : ''}
                        ${order.status === 'preparing' ? `
                            <button onclick="updateOrderStatus(${order.id}, 'ready')" class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                ✓ Mark Ready
                            </button>
                        ` : ''}
                        ${order.status === 'ready' ? `
                            <span class="flex-1 text-center text-emerald-600 font-medium py-2 text-sm">✓ Ready for pickup</span>
                        ` : ''}
                    </div>
                </div>
            `).join('');

            document.getElementById('last-updated').textContent = 'Updated ' + new Date().toLocaleTimeString();
        });
}

function getStatusBadge(status) {
    switch(status) {
        case 'confirmed': return 'bg-amber-100 text-amber-700';
        case 'preparing': return 'bg-blue-100 text-blue-700';
        case 'ready': return 'bg-emerald-100 text-emerald-700';
        default: return 'bg-slate-100 text-slate-700';
    }
}

function updateOrderStatus(id, status) {
    fetch(`{{ url('/chef/orders') }}/${id}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status })
    })
    .then(r => r.json())
    .then(() => loadOrders())
    .catch(err => alert('Error: ' + err.message));
}

// ─── Load Stock ─────────────────────────────────────────────
function loadStock() {
    fetch("{{ route('chef.stock.data') }}")
        .then(r => r.json())
        .then(categories => {
            const container = document.getElementById('stock-container');
            container.innerHTML = categories.map(cat => `
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <h4 class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-3">${cat.nama_kategori}</h4>
                    <div class="space-y-2">
                        ${cat.menus.map(menu => `
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-slate-700">${menu.nama_menu}</span>
                                <input type="number" min="0" value="${menu.stok_hari_ini}"
                                    data-menu-id="${menu.id}"
                                    class="stock-input w-20 border border-slate-300 rounded-lg px-2 py-1 text-sm text-center focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                            </div>
                        `).join('')}
                    </div>
                </div>
            `).join('');
        });
}

function saveAllStock() {
    const btn = document.getElementById('save-stock-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const items = [];
    document.querySelectorAll('.stock-input').forEach(input => {
        items.push({ menu_id: parseInt(input.dataset.menuId), stok: parseInt(input.value) || 0 });
    });

    fetch("{{ route('chef.stock.save') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ items })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = '✓ Saved!';
        setTimeout(() => btn.textContent = 'Save All', 2000);
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Save All';
        alert('Error: ' + err.message);
    });
}

// ─── Init & Polling ─────────────────────────────────────────
loadOrders();
loadStock();
setInterval(loadOrders, 10000); // Poll every 10 seconds
</script>
@endsection
