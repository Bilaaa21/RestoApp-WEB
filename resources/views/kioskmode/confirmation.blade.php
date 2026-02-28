<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed — RestoApp Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); min-height: 100vh; }
        .glass-card { background: rgba(255,255,255,0.05); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); }
        .check-anim { animation: checkBounce 0.8s ease; }
        @keyframes checkBounce {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); opacity: 1; }
        }
        .fade-in { animation: fadeIn 0.6s ease 0.3s forwards; opacity: 0; }
        @keyframes fadeIn { to { opacity: 1; } }
    </style>
</head>
<body class="flex items-center justify-center p-4">

    <div class="text-center max-w-md w-full">
        {{-- Success Icon --}}
        <div class="check-anim w-24 h-24 mx-auto rounded-full bg-emerald-500/20 flex items-center justify-center mb-8">
            <svg class="w-12 h-12 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <div class="fade-in">
            <h1 class="text-3xl font-bold text-white mb-2">Order Sent!</h1>
            <p class="text-slate-400 text-lg mb-8">Your order has been sent to the kitchen</p>

            {{-- Order Info --}}
            <div class="glass-card rounded-2xl p-6 mb-6">
                <div class="text-slate-400 text-sm mb-1">Order Number</div>
                <div class="text-white text-4xl font-bold mb-4">#{{ $order->id }}</div>

                <div class="border-t border-slate-700/50 pt-4 mt-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Table</span>
                        <span class="text-white font-medium">{{ $meja->nomor_meja }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Type</span>
                        <span class="text-white font-medium">{{ $order->jenis_pesanan == 'dine_in' ? 'Dine In' : 'Take Out' }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Items</span>
                        <span class="text-white font-medium">{{ $order->detailPesanan->sum('quantity') }} items</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Total</span>
                        <span class="text-indigo-400 font-bold">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="text-slate-500 text-sm mb-6">
                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3"/><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/></svg>
                Estimated 10-15 minutes
            </div>

            {{-- Actions --}}
            <div class="space-y-3">
                <a href="{{ url('/kiosk/table/'.$meja->id.'/menu?jenis='.$order->jenis_pesanan.'&pax='.($order->pax ?? 1)) }}"
                   class="block w-full py-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold transition">
                    Order More
                </a>
            </div>

            {{-- Auto redirect timer --}}
            <p class="text-slate-600 text-xs mt-8">
                This screen will reset in <span id="countdown">60</span> seconds
            </p>
        </div>
    </div>

    <script>
        // Clear cart data
        sessionStorage.removeItem('kiosk_cart');
        sessionStorage.removeItem('kiosk_jenis');
        sessionStorage.removeItem('kiosk_pax');

        // Auto redirect countdown
        let seconds = 60;
        const countdownEl = document.getElementById('countdown');
        const timer = setInterval(() => {
            seconds--;
            countdownEl.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(timer);
                window.location.href = "{{ url('/kiosk/table/'.$meja->id) }}";
            }
        }, 1000);
    </script>
</body>
</html>
