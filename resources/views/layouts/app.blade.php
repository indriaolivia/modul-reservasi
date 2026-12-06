<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TENO - Tempat Nongkrong Bogor')</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] } } } }
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <style>
        .leaflet-container { max-width: 100% !important; overflow: hidden !important; z-index: 1; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @keyframes toast-in { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        .toast-in { animation: toast-in .25s ease-out; }
        :focus-visible { outline: 2px solid #facc15; outline-offset: 2px; }
        [x-cloak] { display: none !important; }
    </style>
    @stack('head')
</head>

<body class="bg-gray-100 text-gray-800 font-sans antialiased min-h-screen flex flex-col">

{{-- NAVBAR --}}
<nav class="bg-gradient-to-r from-teal-800 to-emerald-600 sticky top-0 z-50 shadow-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">

        <a href="{{ route('home') }}" class="flex items-center gap-2 text-white" aria-label="TENO - Beranda">
            <img src="{{ asset('images/logo-teno.png') }}" alt="TENO" class="h-8 sm:h-9 w-auto object-contain"
                 onerror="this.hidden = true; this.nextElementSibling.hidden = false">
            <span class="text-2xl font-extrabold tracking-tight" hidden>TENO</span>
        </a>

        @php
            $nav = fn ($pola) => request()->routeIs($pola) ? 'text-yellow-400' : 'text-white hover:text-yellow-400';
            $u = auth()->user();
            $pemilik = $u?->isPemilik();
            $belumDibaca = $u ? $u->unreadNotifications()->count() : 0;
            // menu sesuai peran: [route, pola aktif, label, ikon]
            $menuUtama = $pemilik
                ? [['pemilik.reservasi.index', 'pemilik.reservasi.*', 'Reservasi Masuk', 'fa-inbox'],
                   ['pemilik.waitinglist.index', 'pemilik.waitinglist.*', 'Waiting List', 'fa-list-ol'],
                   ['pemilik.meja.index', 'pemilik.meja.*', 'Pengaturan Meja', 'fa-chair']]
                : array_filter([
                   ['home', 'home', 'Beranda', 'fa-house'],
                   ['kafe.index', 'kafe.*', 'Cari Kafe', 'fa-magnifying-glass'],
                   ['peta.index', 'peta.*', 'Peta', 'fa-map'],
                   $u ? ['reservasi.index', ['reservasi.*', 'pembayaran.*', 'waitinglist.*'], 'Reservasi', 'fa-calendar-check'] : null,
                 ]);
        @endphp

        {{-- menu desktop --}}
        <ul class="hidden md:flex items-center gap-7 font-semibold">
            @foreach ($menuUtama as [$r, $pola, $label])
                <li><a href="{{ route($r) }}" class="{{ request()->routeIs(...(array) $pola) ? 'text-yellow-400' : 'text-white hover:text-yellow-400' }} transition">{{ $label }}</a></li>
            @endforeach
            @auth
                <li>
                    <a href="{{ route('notifikasi.index') }}" class="relative {{ $nav('notifikasi.*') }} transition" title="Notifikasi" aria-label="Notifikasi{{ $belumDibaca ? ', ' . $belumDibaca . ' belum dibaca' : '' }}">
                        <i class="fas fa-bell text-lg"></i>
                        @if ($belumDibaca)
                            <span class="absolute -top-2 -right-2.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-yellow-400 text-gray-900 text-[10px] font-bold grid place-items-center">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>
                        @endif
                    </a>
                </li>
                <li class="relative group">
                    <button type="button" class="flex items-center gap-2 text-white hover:text-yellow-400 transition">
                        <i class="fas fa-user-circle text-xl"></i>
                        <span class="max-w-[9rem] truncate">{{ $u->name }}</span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    <div class="absolute right-0 pt-3 w-56 opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible transition">
                        <div class="bg-white rounded-lg shadow-lg overflow-hidden text-gray-700 font-medium">
                            @unless ($pemilik)
                                <a href="{{ route('reservasi.index') }}" class="block px-4 py-3 hover:bg-gray-100"><i class="fas fa-calendar-check mr-2 text-teal-800"></i> Reservasi Saya</a>
                                <a href="{{ route('waitinglist.index') }}" class="block px-4 py-3 hover:bg-gray-100"><i class="fas fa-list-ol mr-2 text-teal-800"></i> Waiting List Saya</a>
                            @endunless
                            <a href="{{ route('favorit.index') }}" class="block px-4 py-3 hover:bg-gray-100"><i class="fas fa-heart mr-2 text-red-500"></i> Kafe Favorit</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-3 hover:bg-gray-100"><i class="fas fa-user-gear mr-2 text-gray-500"></i> Profil</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-3 text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
            @else
                <li><a href="{{ route('login') }}" class="text-white hover:text-yellow-400 transition">Masuk</a></li>
                <li>
                    <a href="{{ route('register') }}"
                       class="bg-white text-teal-800 px-4 py-2 rounded-lg hover:bg-yellow-400 hover:text-gray-900 transition">Daftar</a>
                </li>
            @endauth
        </ul>

        {{-- tombol menu mobile --}}
        <button id="menuBtn" type="button" class="md:hidden text-white text-2xl w-10 h-10 relative" aria-label="Buka menu" aria-expanded="false">
            <i class="fas fa-bars"></i>
            @if ($belumDibaca)<span class="absolute top-1 right-0 w-2.5 h-2.5 rounded-full bg-yellow-400"></span>@endif
        </button>
    </div>

    {{-- menu mobile --}}
    <div id="menuMobile" class="hidden md:hidden border-t border-white/20 px-4 pb-4 text-white font-semibold">
        @foreach ($menuUtama as [$r, $pola, $label, $ikon])
            <a href="{{ route($r) }}" class="block py-3"><i class="fas {{ $ikon }} w-6 text-yellow-400"></i>{{ $label }}</a>
        @endforeach
        @auth
            @unless ($pemilik)
                <a href="{{ route('waitinglist.index') }}" class="block py-3"><i class="fas fa-list-ol w-6 text-yellow-400"></i>Waiting List</a>
            @endunless
            <a href="{{ route('notifikasi.index') }}" class="block py-3"><i class="fas fa-bell w-6 text-yellow-400"></i>Notifikasi @if($belumDibaca)<span class="ml-1 bg-yellow-400 text-gray-900 text-xs rounded-full px-2">{{ $belumDibaca }}</span>@endif</a>
            <a href="{{ route('favorit.index') }}" class="block py-3"><i class="fas fa-heart w-6 text-yellow-400"></i>Favorit</a>
            <a href="{{ route('profile.edit') }}" class="block py-3"><i class="fas fa-user-gear w-6 text-yellow-400"></i>Profil</a>
            <form action="{{ route('logout') }}" method="POST">@csrf
                <button class="py-3 text-yellow-400"><i class="fas fa-sign-out-alt w-6"></i>Keluar ({{ $u->name }})</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="block py-3">Masuk</a>
            <a href="{{ route('register') }}" class="block py-3 text-yellow-400">Daftar</a>
        @endauth
    </div>
</nav>

{{-- NOTIFIKASI --}}
<div id="toastArea" class="fixed top-20 right-4 z-[60] space-y-2 w-[min(22rem,calc(100vw-2rem))]">
    @php
        $pesanToast = array_filter([
            ['ok', session('success')], ['ok', session('ok')], ['ok', session('status') === 'profile-updated' ? 'Profil disimpan.' : null],
            ['ok', session('status') === 'password-updated' ? 'Password diperbarui.' : null],
            ['gagal', session('error')], ['gagal', $errors->first('aksi') ?: null],
        ], fn ($p) => $p[1]);
    @endphp
    @foreach ($pesanToast as [$tipe, $teks])
        <div class="toast-in {{ $tipe === 'ok' ? 'bg-emerald-600' : 'bg-red-600' }} text-white px-4 py-3 rounded-lg shadow-lg text-sm font-medium flex gap-2 items-start" data-toast>
            <i class="fas {{ $tipe === 'ok' ? 'fa-check-circle' : 'fa-exclamation-circle' }} mt-0.5"></i>
            <span>{{ $teks }}</span>
        </div>
    @endforeach
</div>

<main class="flex-1">
    @yield('content')
</main>

{{-- FOOTER --}}
<footer class="bg-gray-800 text-gray-300 mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid gap-8 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-2 text-white mb-3">
                <img src="{{ asset('images/logo-teno.png') }}" alt="TENO" class="h-8 w-auto object-contain opacity-90"
                     onerror="this.hidden = true; this.nextElementSibling.hidden = false">
                <span class="text-xl font-extrabold" hidden>TENO</span>
            </div>
            <p class="text-sm leading-relaxed">Platform pencarian, rekomendasi, dan reservasi kafe di Kota Bogor. Temukan kafe yang cocok, lalu pesan meja langsung dari halaman kafe.</p>
        </div>
        <div>
            <h4 class="text-white font-semibold mb-3">Jelajahi</h4>
            <ul class="space-y-2 text-sm">
                <li><a class="hover:text-yellow-400" href="{{ route('kafe.index') }}">Cari kafe</a></li>
                <li><a class="hover:text-yellow-400" href="{{ route('peta.index') }}">Peta dan kafe terdekat</a></li>
                <li><a class="hover:text-yellow-400" href="{{ route('favorit.index') }}">Kafe favorit</a></li>
                @unless (auth()->user()?->isPemilik())
                    <li><a class="hover:text-yellow-400" href="{{ route('reservasi.index') }}">Reservasi saya</a></li>
                @endunless
            </ul>
        </div>
        <div>
            <h4 class="text-white font-semibold mb-3">Cara kerja</h4>
            <p class="text-sm leading-relaxed">Skor kafe dihitung dari kecocokan preferensi, rating, jarak, dan ketersediaan meja. Reservasi diverifikasi pemilik kafe, lalu dikonfirmasi dengan DP 30%.</p>
        </div>
    </div>
    <div class="bg-gradient-to-r from-teal-800 to-emerald-600 text-center py-4">
        <p class="text-sm text-white">&copy; {{ date('Y') }} TENO. All Rights Reserved</p>
    </div>
</footer>

<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // menu mobile
    const btn = document.getElementById('menuBtn'), menu = document.getElementById('menuMobile');
    btn.addEventListener('click', () => {
        const open = menu.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', open);
    });

    // notifikasi hilang sendiri
    document.querySelectorAll('[data-toast]').forEach(t => setTimeout(() => t.remove(), 6000));
    window.toast = (teks, ok = true) => {
        const el = document.createElement('div');
        el.className = 'toast-in text-white px-4 py-3 rounded-lg shadow-lg text-sm font-medium ' + (ok ? 'bg-emerald-600' : 'bg-red-600');
        el.textContent = teks;
        document.getElementById('toastArea').appendChild(el);
        setTimeout(() => el.remove(), 3000);
    };

    // tombol favorit (tanpa reload)
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-fav]');
        if (!b) return;
        e.preventDefault();
        @guest
            window.location = @json(route('login'));
            return;
        @endguest
        b.disabled = true;
        try {
            const r = await fetch(@json(route('favorit.toggle')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ Id_Kafe: b.dataset.fav }),
            });
            if (r.status === 401) { window.location = @json(route('login')); return; }
            const d = await r.json();
            document.querySelectorAll('[data-fav="' + b.dataset.fav + '"]').forEach(x => {
                x.classList.toggle('text-red-500', d.favorit);
                x.classList.toggle('text-gray-400', !d.favorit);
                x.setAttribute('aria-pressed', d.favorit);
                const l = x.querySelector('[data-fav-label]');
                if (l) l.textContent = d.favorit ? 'Tersimpan' : 'Simpan';
            });
            if (b.dataset.hapusKartu !== undefined && !d.favorit) {
                const kartu = b.closest('[data-kartu]');
                if (kartu) { kartu.remove(); document.dispatchEvent(new Event('favorit:berubah')); }
            }
            window.toast(d.pesan);
        } catch (err) {
            window.toast('Gagal memperbarui favorit', false);
        } finally { b.disabled = false; }
    });
})();
</script>
@stack('scripts')
</body>
</html>
