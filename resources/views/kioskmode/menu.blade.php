<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu — RestoApp Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .cat-tab {
            transition: all 0.2s ease;
        }

        .cat-tab.active {
            background: #6366f1;
            color: white;
        }

        .cat-tab:not(.active):hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .menu-card {
            transition: all 0.3s ease;
        }

        .menu-card:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.3);
        }

        .qty-btn {
            transition: all 0.15s ease;
        }

        .qty-btn:hover {
            transform: scale(1.1);
        }

        .cart-float {
            animation: bounceIn 0.5s ease;
        }

        @keyframes bounceIn {
            0% {
                transform: scale(0);
            }

            50% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        .slide-up {
            animation: slideUp 0.4s ease forwards;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="pb-24">

    {{-- Header --}}
    <div class="sticky top-0 z-40 bg-slate-900/80 backdrop-blur-xl border-b border-slate-700/50">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ url('/kiosk/table/' . $meja->id) }}" class="text-slate-400 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <div>
                    <h1 class="text-white font-bold text-lg">Menu</h1>
                    <p class="text-slate-400 text-xs">Table {{ $meja->nomor_meja }} ·
                        {{ $jenis == 'dine_in' ? 'Dine In' : 'Take Out' }}{{ $jenis == 'dine_in' ? ' · ' . $pax . ' guests' : '' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Category Tabs --}}
        <div class="max-w-4xl mx-auto px-4 pb-3">
            <div class="flex gap-2 overflow-x-auto no-scrollbar">
                <button onclick="filterCategory('all')"
                    class="cat-tab active whitespace-nowrap px-4 py-2 rounded-full text-sm font-medium text-slate-300"
                    data-cat="all">
                    All
                </button>
                @foreach ($kategoris as $kat)
                    <button onclick="filterCategory({{ $kat->id }})"
                        class="cat-tab whitespace-nowrap px-4 py-2 rounded-full text-sm font-medium text-slate-300"
                        data-cat="{{ $kat->id }}">
                        {{ $kat->nama_kategori }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="max-w-4xl mx-auto px-4 mt-4">
            <div class="bg-red-500/20 border border-red-500/30 rounded-xl p-4 text-red-300">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Menu Grid --}}
    <div class="max-w-4xl mx-auto px-4 py-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="menu-grid">
            @foreach ($kategoris as $kat)
                @foreach ($kat->menu as $menu)
                    @php
                        $stok = $menu->stokHarian->first() ? $menu->stokHarian->first()->stok : 0;
                        $tersedia = $stok > 0;
                    @endphp
                    <div class="menu-card glass-card rounded-xl p-5 {{ !$tersedia ? 'opacity-40' : '' }}"
                        data-category="{{ $kat->id }}" data-menu-id="{{ $menu->id }}">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1">
                                <h3 class="text-white font-semibold text-base">{{ $menu->nama_menu }}</h3>
                                <p class="text-slate-400 text-xs mt-1">{{ $kat->nama_kategori }}</p>
                            </div>
                            @if ($tersedia)
                                <span
                                    class="bg-emerald-500/20 text-emerald-400 text-xs px-2 py-1 rounded-lg font-medium">{{ $stok }}
                                    left</span>
                            @else
                                <span class="bg-red-500/20 text-red-400 text-xs px-2 py-1 rounded-lg font-medium">Sold
                                    Out</span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between mt-4">
                            <span class="text-indigo-400 font-bold text-lg">Rp
                                {{ number_format($menu->harga, 0, ',', '.') }}</span>

                            @if ($tersedia)
                                <div class="flex items-center gap-2">
                                    <button onclick="changeQty({{ $menu->id }}, -1)"
                                        class="qty-btn w-8 h-8 rounded-lg bg-slate-700/50 text-slate-300 flex items-center justify-center hover:bg-slate-600/50 hidden"
                                        data-minus="{{ $menu->id }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M20 12H4" />
                                        </svg>
                                    </button>
                                    <span class="text-white font-semibold w-6 text-center hidden"
                                        data-qty-display="{{ $menu->id }}">0</span>
                                    <button onclick="changeQty({{ $menu->id }}, 1)"
                                        class="qty-btn w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center hover:bg-indigo-500"
                                        data-plus="{{ $menu->id }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v16m8-8H4" />
                                        </svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Floating Cart Button --}}
    <div id="cart-float" class="fixed bottom-6 left-1/2 -translate-x-1/2 hidden z-50">
        <button onclick="goToCart()"
            class="cart-float flex items-center gap-3 bg-indigo-600 hover:bg-indigo-500 text-white px-8 py-4 rounded-2xl shadow-2xl shadow-indigo-500/30 transition font-semibold">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z" />
            </svg>
            <span id="cart-count">0</span> items · <span id="cart-total">Rp 0</span>
        </button>
    </div>

    <script>
        const cart = {};
        const menuData = @json($menuData);

        const menuMap = {};
        menuData.forEach(m => menuMap[m.id] = m);

        function changeQty(menuId, delta) {
            const menu = menuMap[menuId];
            if (!menu) return;

            if (!cart[menuId]) cart[menuId] = 0;
            cart[menuId] += delta;

            if (cart[menuId] < 0) cart[menuId] = 0;
            if (cart[menuId] > menu.stok) cart[menuId] = menu.stok;

            updateUI(menuId);
            updateCartFloat();
        }

        function updateUI(menuId) {
            const qty = cart[menuId] || 0;
            const minusBtn = document.querySelector(`[data-minus="${menuId}"]`);
            const qtyDisplay = document.querySelector(`[data-qty-display="${menuId}"]`);

            if (qty > 0) {
                minusBtn?.classList.remove('hidden');
                qtyDisplay?.classList.remove('hidden');
                qtyDisplay.textContent = qty;
            } else {
                minusBtn?.classList.add('hidden');
                qtyDisplay?.classList.add('hidden');
            }
        }

        function updateCartFloat() {
            let totalItems = 0;
            let totalPrice = 0;

            Object.keys(cart).forEach(id => {
                if (cart[id] > 0) {
                    totalItems += cart[id];
                    totalPrice += cart[id] * menuMap[id].harga;
                }
            });

            const floatEl = document.getElementById('cart-float');
            if (totalItems > 0) {
                floatEl.classList.remove('hidden');
            } else {
                floatEl.classList.add('hidden');
            }

            document.getElementById('cart-count').textContent = totalItems;
            document.getElementById('cart-total').textContent = 'Rp ' + totalPrice.toLocaleString('id-ID');
        }

        function filterCategory(catId) {
            document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
            document.querySelector(`[data-cat="${catId}"]`).classList.add('active');

            document.querySelectorAll('.menu-card').forEach(card => {
                if (catId === 'all' || card.dataset.category == catId) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        }

        function goToCart() {
            // Store cart in sessionStorage and navigate to cart page
            const cartItems = [];
            Object.keys(cart).forEach(id => {
                if (cart[id] > 0) {
                    cartItems.push({
                        menu_id: parseInt(id),
                        qty: cart[id],
                        nama: menuMap[id].nama,
                        harga: menuMap[id].harga,
                        notes: ''
                    });
                }
            });
            sessionStorage.setItem('kiosk_cart', JSON.stringify(cartItems));
            sessionStorage.setItem('kiosk_jenis', '{{ $jenis }}');
            sessionStorage.setItem('kiosk_pax', '{{ $pax }}');
            window.location.href = "{{ url('/kiosk/table/' . $meja->id . '/cart') }}";
        }
    </script>
</body>

</html>
