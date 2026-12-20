@extends('layouts.clinic')
@section('title', 'Reminder Booking — Lumina Smile and Skin')

@section('content')
<div class="card" style="max-width:600px;margin:0 auto;">
    <h1 style="margin:0 0 6px;font-size:24px;">Notifikasi / Reminder Booking</h1>
    <p style="margin:0 0 14px;color:var(--muted);font-size:14px;">Template pesan pengingat siap kirim ke WhatsApp pasien.</p>

    <textarea id="msgBox" rows="8" style="width:100%;padding:12px;border:1px solid var(--border);border-radius:12px;font-family:inherit;font-size:14px;" readonly>{{ $message }}</textarea>

    <div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;">
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('msgBox').value)" style="padding:10px 16px;border:1px solid var(--border);border-radius:10px;background:#fff;font-weight:700;cursor:pointer;">Copy Pesan</button>
        @if ($waUrl)
            <a href="{{ $waUrl }}" target="_blank" style="padding:10px 16px;border-radius:10px;background:var(--teal);color:#fff;text-decoration:none;font-weight:700;">Kirim via WhatsApp</a>
        @endif
        <a href="{{ url()->previous() }}" style="padding:10px 16px;border-radius:10px;color:var(--muted);text-decoration:none;font-weight:600;">Kembali</a>
    </div>
</div>
@endsection