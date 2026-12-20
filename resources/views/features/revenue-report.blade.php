@extends('layouts.clinic')
@section('title', 'Laporan Pendapatan — Lumina Smile and Skin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Laporan Pendapatan</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;">Lunas dihitung menurut waktu pembayaran; belum lunas menurut tanggal kunjungan (booking batal / no-show tidak dihitung).</p>
    </div>
    <form method="GET" action="{{ route('reports.revenue') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="date" name="from" value="{{ $from }}" style="padding:8px 10px;border:1px solid var(--border);border-radius:10px;">
        <span>s/d</span>
        <input type="date" name="to" value="{{ $to }}" style="padding:8px 10px;border:1px solid var(--border);border-radius:10px;">
        <button type="submit" style="padding:8px 14px;border:0;border-radius:10px;background:var(--teal);color:#fff;font-weight:700;cursor:pointer;">Filter</button>
        <button type="button" onclick="window.print()" style="padding:8px 14px;border:1px solid var(--border);border-radius:10px;background:#fff;font-weight:600;cursor:pointer;">Cetak</button>
    </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:18px;">
    <div class="card" style="background:var(--teal-soft);"><div style="font-size:12px;color:var(--ok-ink);">Total Lunas (Paid)</div><div style="font-size:24px;font-weight:800;color:var(--ok-ink);">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div></div>
    <div class="card" style="background:var(--peach-soft);"><div style="font-size:12px;color:var(--err-ink);">Belum Lunas (Unpaid)</div><div style="font-size:24px;font-weight:800;color:var(--err-ink);">Rp {{ number_format($totalUnpaid, 0, ',', '.') }}</div></div>
    <div class="card" style="background:var(--warn-bg);"><div style="font-size:12px;color:var(--warn-ink);">Direfund</div><div style="font-size:24px;font-weight:800;color:var(--warn-ink);">Rp {{ number_format($totalRefunded, 0, ',', '.') }}</div></div>
    <div class="card">
        <div style="font-size:12px;color:var(--muted);margin-bottom:6px;">Lunas per Metode</div>
        @foreach ($byMethod as $method => $sum)
            <div style="font-size:13px;"><strong>{{ strtoupper($method) }}:</strong> Rp {{ number_format($sum, 0, ',', '.') }}</div>
        @endforeach
    </div>
</div>

<div class="card" style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead><tr style="background:#F8FAFA;color:var(--muted);"><th style="padding:10px;text-align:left;">Kode</th><th style="padding:10px;text-align:left;">Pasien</th><th style="padding:10px;text-align:left;">Metode</th><th style="padding:10px;text-align:left;">Status</th><th style="padding:10px;text-align:left;">Nominal</th><th style="padding:10px;text-align:left;">Waktu Bayar</th></tr></thead>
        <tbody>
            @foreach ($payments as $p)
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><strong>{{ optional($p->appointment)->booking_code }}</strong></td>
                    <td style="padding:10px;">{{ optional(optional($p->appointment)->patient)->full_name }}</td>
                    <td style="padding:10px;">{{ strtoupper($p->payment_method) }}</td>
                    <td style="padding:10px;"><span class="badge badge-{{ $p->status }}">{{ $p->status }}</span></td>
                    <td style="padding:10px;">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                    <td style="padding:10px;">{{ $p->paid_at ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection