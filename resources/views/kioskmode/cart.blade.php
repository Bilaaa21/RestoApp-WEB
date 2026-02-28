<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart — RestoApp Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); min-height: 100vh; }
        .glass-card { background: rgba(255,255,255,0.05); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); }
        .qty-btn { transition: all 0.15s ease; }
        .qty-btn:hover { transform: scale(1.1); }
    </style>
</head>
<body class="pb-32">

    {{-- Header --}}
    <div class="sticky top-0 z-40 bg-slate-900/80 backdrop-blur-xl border-b border-slate-700/50">
        <div class="max-w-2xl mx-auto px-4 py-4 flex items-center gap-3">
            <a href="{{ url('/kiosk/table/'.$meja->id.'/menu?jenis='.request('jenis','dine_in').'&pax='.request('pax',1)) }}" class="text-slate-400 hover:text-white transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-white font-bold text-lg">Your Order</h1>
                <p class="text-slate-400 text-xs">Table {{ $meja->nomor_meja }}</p>
            </div>
        </div>
    </div>

    {{-- Error messages --}}
    <div id="error-box" class="max-w-2xl mx-auto px-4 mt-4 hidden">
        <div class="bg-red-500/20 border border-red-500/30 rounded-xl p-4 text-red-300" id="error-text"></div>
    </div>

    {{-- Cart Items --}}
    <div class="max-w-2xl mx-auto px-4 py-6 space-y-3" id="cart-items">
        {{-- Rendered by JS --}}
    </div>

    {{-- Empty state --}}
    <div id="empty-state" class="max-w-2xl mx-auto px-4 py-20 text-center hidden">
        <svg class="w-16 h-16 text-slate-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/>
        </svg>
        <p class="text-slate-500 text-lg">Your cart is empty</p>
        <a href="{{ url('/kiosk/table/'.$meja->id.'/menu?jenis='.request('jenis','dine_in').'&pax='.request('pax',1)) }}" class="text-indigo-400 hover:text-indigo-300 mt-2 inline-block">Browse menu →</a>
    </div>

    {{-- Bottom Bar --}}
    <div id="bottom-bar" class="fixed bottom-0 left-0 right-0 bg-slate-900/95 backdrop-blur-xl border-t border-slate-700/50 p-4 z-50 hidden">
        <div class="max-w-2xl mx-auto">
            <div class="flex justify-between items-center mb-4">
                <span class="text-slate-400">Total</span>
                <span class="text-white text-2xl font-bold" id="total-price">Rp 0</span>
            </div>
            <button onclick="placeOrder()" id="place-order-btn" class="w-full py-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-lg transition flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Place Order
            </button>
        </div>
    </div>

    <script>
        let cartItems = JSON.parse(sessionStorage.getItem('kiosk_cart') || '[]');
        const jenis = sessionStorage.getItem('kiosk_jenis') || 'dine_in';
        const pax = sessionStorage.getItem('kiosk_pax') || 1;

        function renderCart() {
            const container = document.getElementById('cart-items');
            const emptyState = document.getElementById('empty-state');
            const bottomBar = document.getElementById('bottom-bar');

            if (cartItems.length === 0) {
                container.innerHTML = '';
                emptyState.classList.remove('hidden');
                bottomBar.classList.add('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            bottomBar.classList.remove('hidden');

            let html = '';
            let total = 0;

            cartItems.forEach((item, idx) => {
                const subtotal = item.harga * item.qty;
                total += subtotal;

                html += `
                <div class="glass-card rounded-xl p-4">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <h3 class="text-white font-semibold">${item.nama}</h3>
                            <p class="text-indigo-400 text-sm font-medium">Rp ${item.harga.toLocaleString('id-ID')}</p>
                        </div>
                        <button onclick="removeItem(${idx})" class="text-slate-500 hover:text-red-400 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <button onclick="updateQty(${idx}, -1)" class="qty-btn w-8 h-8 rounded-lg bg-slate-700/50 text-slate-300 flex items-center justify-center hover:bg-slate-600/50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                            </button>
                            <span class="text-white font-semibold w-6 text-center">${item.qty}</span>
                            <button onclick="updateQty(${idx}, 1)" class="qty-btn w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center hover:bg-indigo-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </button>
                        </div>
                        <span class="text-white font-semibold">Rp ${subtotal.toLocaleString('id-ID')}</span>
                    </div>

                    <div class="mt-3">
                        <input type="text" placeholder="Notes (optional)" value="${item.notes || ''}"
                            onchange="updateNotes(${idx}, this.value)"
                            class="w-full bg-slate-800/50 border border-slate-700/50 rounded-lg px-3 py-2 text-sm text-slate-300 placeholder-slate-600 focus:outline-none focus:border-indigo-500/50">
                    </div>
                </div>`;
            });

            container.innerHTML = html;
            document.getElementById('total-price').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function updateQty(idx, delta) {
            cartItems[idx].qty += delta;
            if (cartItems[idx].qty <= 0) cartItems.splice(idx, 1);
            sessionStorage.setItem('kiosk_cart', JSON.stringify(cartItems));
            renderCart();
        }

        function removeItem(idx) {
            cartItems.splice(idx, 1);
            sessionStorage.setItem('kiosk_cart', JSON.stringify(cartItems));
            renderCart();
        }

        function updateNotes(idx, notes) {
            cartItems[idx].notes = notes;
            sessionStorage.setItem('kiosk_cart', JSON.stringify(cartItems));
        }

        function placeOrder() {
            const btn = document.getElementById('place-order-btn');
            btn.disabled = true;
            btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Processing...';

            const formData = {
                jenis_pesanan: jenis,
                pax: parseInt(pax),
                items: cartItems.map(item => ({
                    menu_id: item.menu_id,
                    qty: item.qty,
                    notes: item.notes || null
                }))
            };

            fetch("{{ url('/kiosk/table/'.$meja->id.'/order') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(async res => {
                if (res.redirected) {
                    sessionStorage.removeItem('kiosk_cart');
                    sessionStorage.removeItem('kiosk_jenis');
                    sessionStorage.removeItem('kiosk_pax');
                    window.location.href = res.url;
                    return;
                }
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || data.errors?.order?.[0] || 'Order failed');
                }
                // If JSON response with redirect
                if (data.redirect) {
                    sessionStorage.removeItem('kiosk_cart');
                    window.location.href = data.redirect;
                }
            })
            .catch(err => {
                const errBox = document.getElementById('error-box');
                const errText = document.getElementById('error-text');
                errBox.classList.remove('hidden');
                errText.textContent = err.message;
                btn.disabled = false;
                btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Place Order';
            });
        }

        renderCart();
    </script>
</body>
</html>
