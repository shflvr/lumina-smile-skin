@extends('layouts.clinic')

@section('title', 'Cek Antrean — Lumina Smile and Skin')

@section('content')
<div style="max-width:520px;margin:30px auto;text-align:center;">
    <span class="eyebrow">Antrean live</span>
    <h1 class="display" style="margin:0 0 8px;font-size:36px;">Cek status antreanmu</h1>
    <p class="muted" style="margin:0 0 24px;">Masukkan kode booking yang kamu terima saat reservasi.</p>

    <form method="GET" action="{{ route('queue.lookup') }}" class="card" style="display:grid;gap:14px;text-align:left;">
        <div class="field">
            <label for="code">Kode booking</label>
            <input class="input" type="text" id="code" name="code" value="{{ old('code') }}" placeholder="LSS-20261221-K7M2QX9P" required autofocus autocomplete="off" style="text-transform:uppercase;">
        </div>
        <button type="submit" class="btn btn-primary">Lihat Antrean</button>
    </form>

    @auth
        @if (auth()->user()->role === 'patient')
            <p class="auth-alt">Lupa kodenya? Lihat di <a href="{{ route('patient.home') }}"><strong>Akun Saya</strong></a>.</p>
        @endif
    @endauth
</div>
@endsection
