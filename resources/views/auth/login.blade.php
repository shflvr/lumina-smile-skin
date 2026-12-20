@extends('layouts.clinic')

@section('title', 'Masuk — Lumina Smile and Skin')

@section('content')
<div class="auth-wrap">
    <aside class="auth-side">
        <h2>Selamat datang kembali</h2>
        <p>Masuk untuk mengelola jadwal kunjunganmu, atau mulai bekerja bila kamu staf klinik.</p>
        <ul>
            <li>Lihat riwayat &amp; catatan kontrol</li>
            <li>Ubah atau batalkan jadwal sendiri</li>
            <li>Pantau antrean secara langsung</li>
        </ul>
    </aside>
    <section class="auth-form">
        <h1 class="display">Masuk</h1>
        <p class="muted" style="margin:0;font-size:14px;">Pasien maupun staf (resepsionis &amp; dokter) masuk lewat halaman ini.</p>

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>

        <p class="auth-alt">Pasien baru? <a href="{{ route('register') }}"><strong>Buat akun gratis</strong></a><br>
            Tidak ingin daftar? <a href="{{ route('booking.create') }}">Booking tanpa akun</a></p>
    </section>
</div>
@endsection
