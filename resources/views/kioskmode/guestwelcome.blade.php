<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome — RestoApp Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn-dine:hover { transform: translateY(-2px); box-shadow: 0 20px 40px rgba(99,102,241,0.3); }
        .btn-take:hover { transform: translateY(-2px); box-shadow: 0 20px 40px rgba(245,158,11,0.3); }
        .btn-dine, .btn-take { transition: all 0.3s ease; }
        .fade-in { animation: fadeIn 0.6s ease forwards; }
        .slide-up { animation: slideUp 0.5s ease forwards; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .pax-btn { transition: all 0.2s ease; }
        .pax-btn:hover { transform: scale(1.1); }
        .pax-btn.active { background: #6366f1; color: white; transform: scale(1.15); box-shadow: 0 0 20px rgba(99,102,241,0.5); }
    </style>
</head>
<body class="flex items-center justify-center p-4">

    {{-- STEP 1: Mode Selection --}}
    <div id="step-mode" class="fade-in text-center max-w-lg w-full">
        {{-- Logo --}}
        <div class="mb-8">
            <div class="w-24 h-24 mx-auto rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-2xl mb-6">
                <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                </svg>
            </div>
            <h1 class="text-4xl font-bold text-white mb-2">RestoApp</h1>
            <p class="text-slate-400 text-lg">Table {{ $meja->nomor_meja }}</p>
        </div>

        <p class="text-slate-300 text-xl mb-10 font-light">Welcome, please choose your order type</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            {{-- Dine In --}}
            <button onclick="showPax()" class="btn-dine glass-card rounded-2xl p-8 text-center cursor-pointer group">
                <div class="w-16 h-16 mx-auto rounded-xl bg-indigo-500/20 flex items-center justify-center mb-4 group-hover:bg-indigo-500/30 transition">
                    <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                    </svg>
                </div>
                <h3 class="text-white text-xl font-semibold mb-1">Dine In</h3>
                <p class="text-slate-400 text-sm">Eat at the restaurant</p>
            </button>

            {{-- Take Out --}}
            <a href="{{ url('/kiosk/table/'.$meja->id.'/menu?jenis=take_away&pax=1') }}" class="btn-take glass-card rounded-2xl p-8 text-center cursor-pointer group block">
                <div class="w-16 h-16 mx-auto rounded-xl bg-amber-500/20 flex items-center justify-center mb-4 group-hover:bg-amber-500/30 transition">
                    <svg class="w-8 h-8 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <h3 class="text-white text-xl font-semibold mb-1">Take Out</h3>
                <p class="text-slate-400 text-sm">Order to go</p>
            </a>
        </div>
    </div>

    {{-- STEP 2: Pax Selection (Dine In) --}}
    <div id="step-pax" class="fade-in text-center max-w-lg w-full hidden">
        <button onclick="showMode()" class="text-slate-400 hover:text-white transition mb-8 inline-flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back
        </button>

        <div class="glass-card rounded-2xl p-8">
            <div class="w-16 h-16 mx-auto rounded-xl bg-indigo-500/20 flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <h2 class="text-white text-2xl font-bold mb-2">Number of Guests</h2>
            <p class="text-slate-400 mb-6">How many people are dining?</p>

            <div class="grid grid-cols-5 gap-3 mb-8" id="pax-grid">
                @for($i = 1; $i <= 10; $i++)
                <button onclick="selectPax({{ $i }})" class="pax-btn w-14 h-14 mx-auto rounded-xl bg-slate-700/50 text-white font-semibold text-lg hover:bg-slate-600/50 flex items-center justify-center" data-pax="{{ $i }}">
                    {{ $i }}
                </button>
                @endfor
            </div>

            <a id="pax-continue" href="#" class="block w-full py-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-lg transition opacity-50 pointer-events-none">
                Continue
            </a>
        </div>
    </div>

    <script>
        let selectedPax = 0;

        function showPax() {
            document.getElementById('step-mode').classList.add('hidden');
            document.getElementById('step-pax').classList.remove('hidden');
        }

        function showMode() {
            document.getElementById('step-pax').classList.add('hidden');
            document.getElementById('step-mode').classList.remove('hidden');
        }

        function selectPax(num) {
            selectedPax = num;
            document.querySelectorAll('.pax-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[data-pax="${num}"]`).classList.add('active');

            const continueBtn = document.getElementById('pax-continue');
            continueBtn.classList.remove('opacity-50', 'pointer-events-none');
            continueBtn.href = "{{ url('/kiosk/table/'.$meja->id.'/menu') }}?jenis=dine_in&pax=" + num;
        }
    </script>
</body>
</html>
