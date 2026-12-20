<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lumina Smile and Skin')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;1,9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/lumina.css') }}?v=2">
    @stack('styles')
</head>
<body>
    {{-- Ikon (sprite) dipakai ulang di seluruh halaman: <svg><use href="#i-smile"/></svg> --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <defs>
            <symbol id="i-smile" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01M15 9h.01"/></symbol>
            <symbol id="i-sparkle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 16l.7 1.8L21.5 18.5l-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7z"/></symbol>
            <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
            <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
            <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></symbol>
        </defs>
    </svg>

    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('booking.create') }}">
                <span class="brand-mark"><svg><use href="#i-smile"/></svg></span>
                <span>Lumina <small>Smile &amp; Skin</small></span>
            </a>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu">☰</button>
            <nav class="nav" id="mainNav">
                <a href="{{ route('booking.create') }}" class="{{ request()->routeIs('booking.*') ? 'active' : '' }}">Booking</a>
                <a href="{{ route('treatments.index') }}" class="{{ request()->routeIs('treatments.*') ? 'active' : '' }}">Layanan</a>
                <a href="{{ route('doctors.calendar') }}" class="{{ request()->routeIs('doctors.*') ? 'active' : '' }}">Jadwal Dokter</a>
                <a href="{{ route('queue.lookup') }}" class="{{ request()->routeIs('queue.*') ? 'active' : '' }}">Cek Antrean</a>
                @auth
                    @php $role = auth()->user()->role; @endphp
                    @if ($role === 'patient')
                        <a href="{{ route('patient.home') }}" class="{{ request()->routeIs('patient.*') ? 'active' : '' }}">Akun Saya</a>
                    @endif
                    @if (in_array($role, ['receptionist', 'doctor'], true))
                        <a href="{{ route('waiting.time') }}" class="{{ request()->routeIs('waiting.*') ? 'active' : '' }}">Waiting Time</a>
                    @endif
                    @if ($role === 'receptionist')
                        <a href="{{ route('clinic.dashboard') }}" class="{{ request()->routeIs('clinic.dashboard') ? 'active' : '' }}">Dashboard</a>
                        <a href="{{ route('reception.queue') }}" class="{{ request()->routeIs('reception.*') ? 'active' : '' }}">Resepsionis</a>
                        <a href="{{ route('reports.revenue') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Laporan</a>
                    @endif
                    @if ($role === 'doctor')
                        <a href="{{ route('doctor.queue') }}" class="{{ request()->routeIs('doctor.*') ? 'active' : '' }}">Dokter</a>
                    @endif
                    <span class="user-chip"><i>{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</i>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-primary">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    @yield('hero')

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <b>Lumina Smile &amp; Skin</b> — Dental &amp; Skin Clinic<br>
        Perawatan gigi dan kulit dengan reservasi online yang mudah.
    </footer>

    <script>
        document.getElementById('navToggle')?.addEventListener('click', () => {
            document.getElementById('mainNav').classList.toggle('open');
        });
    </script>
    @stack('scripts')
</body>
</html>
