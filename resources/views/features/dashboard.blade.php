@extends('layouts.clinic')
@section('title', 'Dashboard Statistik — Lumina Smile and Skin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Dashboard Statistik Klinik</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;">Ringkasan booking dan pendapatan Lumina Smile &amp; Skin untuk tanggal {{ $date }}.</p>
    </div>
    <form method="GET" action="{{ route('clinic.dashboard') }}" style="display:flex;gap:8px;">
        <input type="date" name="date" value="{{ $date }}" style="padding:8px 12px;border:1px solid var(--border);border-radius:10px;">
        <button type="submit" style="padding:8px 14px;border:0;border-radius:10px;background:var(--teal);color:#fff;font-weight:700;cursor:pointer;">Tampilkan</button>
    </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:18px;">
    <div class="card"><div style="font-size:12px;color:var(--muted);">Total Pasien</div><div style="font-size:28px;font-weight:800;color:var(--teal);">{{ $totalPatients }}</div></div>
    <div class="card"><div style="font-size:12px;color:var(--muted);">Booking ({{ $date }})</div><div style="font-size:28px;font-weight:800;color:var(--teal);">{{ $todayBookings }}</div></div>
    <div class="card" style="background:var(--teal-soft);"><div style="font-size:12px;color:var(--ok-ink);">Pendapatan Lunas ({{ $date }})</div><div style="font-size:22px;font-weight:800;color:var(--ok-ink);">Rp {{ number_format($paidRevenue, 0, ',', '.') }}</div></div>
    <div class="card" style="background:var(--peach-soft);"><div style="font-size:12px;color:var(--err-ink);">Belum Dibayar ({{ $date }})</div><div style="font-size:22px;font-weight:800;color:var(--err-ink);">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px;">
    <div class="card">
        <h3 style="margin:0 0 10px;font-size:16px;">Booking per Unit ({{ $date }})</h3>
        <div style="display:flex;gap:16px;font-size:14px;">
            <div><strong>Dental:</strong> {{ $unitBreakdown['dental'] ?? 0 }}</div>
            <div><strong>Skin:</strong> {{ $unitBreakdown['skin'] ?? 0 }}</div>
        </div>
    </div>
    <div class="card">
        <h3 style="margin:0 0 10px;font-size:16px;">Ringkasan Status ({{ $date }})</h3>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            @foreach ($statusCounts as $st => $cnt)
                <span class="badge badge-{{ $st }}">{{ $st }}: {{ $cnt }}</span>
            @endforeach
        </div>
    </div>
</div>

<div class="card" style="overflow-x:auto;">
    <h3 style="margin:0 0 12px;font-size:16px;">Booking Terbaru</h3>
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead><tr style="background:#F8FAFA;color:var(--muted);"><th style="padding:10px;text-align:left;">Kode</th><th style="padding:10px;text-align:left;">Pasien</th><th style="padding:10px;text-align:left;">Dokter</th><th style="padding:10px;text-align:left;">Status</th></tr></thead>
        <tbody>
            @foreach ($recentAppointments as $a)
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><strong>{{ $a->booking_code }}</strong></td>
                    <td style="padding:10px;"><a href="{{ route('patients.show', $a->patient_id) }}" style="color:var(--teal);text-decoration:none;font-weight:600;">{{ optional($a->patient)->full_name }}</a></td>
                    <td style="padding:10px;">{{ optional(optional($a->doctor)->user)->name }}</td>
                    <td style="padding:10px;"><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection