@extends('layouts.app')
@section('title', 'Waiter Dashboard')
@section('page-title', 'Service — Table Status')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-4 text-sm">
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-emerald-400"></span> Available</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-amber-400"></span> Ordering</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-blue-400"></span> Served</span>
    </div>
    <span class="text-xs text-slate-400" id="last-updated">Auto-refreshing...</span>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4" id="tables-grid">
    <div class="text-center py-12 text-slate-400 col-span-full">Loading tables...</div>
</div>
@endsection

@section('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function loadTables() {
    fetch("{{ route('waiter.tables.data') }}")
        .then(r => r.json())
        .then(tables => {
            const grid = document.getElementById('tables-grid');

            grid.innerHTML = tables.map(table => {
                const colors = {
                    'available': { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-700', dot: 'bg-emerald-400' },
                    'ordering': { bg: 'bg-amber-50', border: 'border-amber-200', text: 'text-amber-700', dot: 'bg-amber-400' },
                    'served': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-700', dot: 'bg-blue-400' },
                };
                const c = colors[table.status] || colors['available'];

                return `
                <div class="bg-white rounded-xl border-2 ${c.border} p-5 text-center hover:shadow-lg transition">
                    <div class="w-10 h-10 rounded-full ${c.bg} flex items-center justify-center mx-auto mb-3">
                        <span class="w-3 h-3 rounded-full ${c.dot}"></span>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-1">Table ${table.nomor_meja}</h3>
                    <span class="text-xs font-medium ${c.text} capitalize">${table.status}</span>

                    ${table.order ? `
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <p class="text-xs text-slate-500">Order #${table.order.id}</p>
                            <p class="text-xs text-slate-500">${table.order.items} items · ${table.order.waktu}</p>
                            <p class="text-xs font-medium ${c.text} capitalize">${table.order.status}</p>
                        </div>
                    ` : ''}

                    ${table.status !== 'available' ? `
                        <button onclick="resetTable(${table.id})"
                            class="mt-3 w-full py-2 rounded-lg bg-slate-100 hover:bg-red-50 hover:text-red-600 text-slate-600 text-xs font-medium transition">
                            Reset Table
                        </button>
                    ` : ''}
                </div>`;
            }).join('');

            document.getElementById('last-updated').textContent = 'Updated ' + new Date().toLocaleTimeString();
        });
}

function resetTable(tableId) {
    if (!confirm('Reset this table? Active orders will be cancelled.')) return;

    fetch(`{{ url('/waiter/tables') }}/${tableId}/reset`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(() => loadTables())
    .catch(err => alert('Error: ' + err.message));
}

loadTables();
setInterval(loadTables, 10000);
</script>
@endsection
