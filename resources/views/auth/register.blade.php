@extends('layouts.clinic')

@section('title', 'Daftar Akun Pasien — Lumina Smile and Skin')

@section('content')
<div class="auth-wrap">
    <aside class="auth-side">
        <h2>Akun pasien Lumina</h2>
        <p>Semua kunjunganmu di satu tempat, aman dan mudah diakses kapan saja.</p>
        <ul>
            <li>Data terisi otomatis saat booking</li>
            <li>Reschedule &amp; batal mandiri</li>
            <li>Riwayat, resep, dan jadwal kontrol</li>
            <li>Booking tanpa akun tetap bisa</li>
        </ul>
    </aside>
    <section class="auth-form">
        <h1 class="display">Daftar</h1>
        <p class="muted" style="margin:0;font-size:14px;">Gratis, dan hanya butuh satu menit.</p>

        <form method="POST" action="{{ route('register.post') }}">
            @csrf
            <div class="field">
                <label for="full_name">Nama lengkap</label>
                <input class="input" type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="120" autocomplete="name">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="phone">No. WhatsApp / telepon</label>
                    <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" placeholder="0812xxxxxxx">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    <span class="hint">Minimal 8 karakter.</span>
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi password</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="birth_date">Tanggal lahir <span class="muted" style="font-weight:500;">(opsional)</span></label>
                    <input class="input" type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" max="{{ now()->subDay()->toDateString() }}">
                </div>
                <div class="field">
                    <label for="gender">Jenis kelamin <span class="muted" style="font-weight:500;">(opsional)</span></label>
                    <select class="input" id="gender" name="gender">
                        <option value="">—</option>
                        <option value="female" @selected(old('gender') === 'female')>Perempuan</option>
                        <option value="male" @selected(old('gender') === 'male')>Laki-laki</option>
                    </select>
                </div>
            </div>
            <div class="field" style="background:var(--cream);padding:14px;border-radius:14px;">
                <label for="claim_code">Pernah booking di Lumina sebelumnya?</label>
                <input class="input" type="text" id="claim_code" name="claim_code" value="{{ old('claim_code') }}" placeholder="Kode booking lama, mis. LSS-20261221-K7M2QX9P" maxlength="40" autocomplete="off">
                <span class="hint">Isi satu kode booking lama agar riwayatmu otomatis terhubung ke akun ini. Ini juga melindungi data medismu dari orang lain.</span>
            </div>
            <button type="submit" class="btn btn-primary">Buat Akun</button>
        </form>

        <p class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}"><strong>Masuk</strong></a></p>
    </section>
</div>
@endsection
