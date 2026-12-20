@extends('layouts.clinic')
@section('title', 'Katalog Layanan — Lumina Smile and Skin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Treatment Catalog</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;">Daftar layanan gigi &amp; perawatan kulit beserta harga dan durasi.</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('treatments.index') }}" class="badge" style="text-decoration:none;{{ !$unit ? 'background:var(--teal);color:#fff;' : '' }}">Semua</a>
        <a href="{{ route('treatments.index', ['unit' => 'dental']) }}" class="badge" style="text-decoration:none;{{ $unit === 'dental' ? 'background:var(--teal);color:#fff;' : '' }}">Dental</a>
        <a href="{{ route('treatments.index', ['unit' => 'skin']) }}" class="badge" style="text-decoration:none;{{ $unit === 'skin' ? 'background:var(--teal);color:#fff;' : '' }}">Skin</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
    @foreach ($treatments as $t)
        <div class="card" style="display:flex;flex-direction:column;gap:8px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="badge {{ optional($t->specialization)->unit === 'skin' ? 'badge-pending' : 'badge-confirmed' }}">
                    {{ strtoupper(optional($t->specialization)->unit ?? '-') }}
                </span>
                @if ($t->requires_dp)
                    <span class="badge badge-pending">Perlu DP</span>
                @endif
            </div>
            <h3 style="margin:4px 0 0;font-size:17px;">{{ $t->name }}</h3>
            <div style="font-size:13px;color:var(--muted);">{{ optional($t->specialization)->name }} · {{ $t->duration_minutes }} menit</div>
            <div style="font-size:20px;font-weight:800;color:var(--teal);margin-top:4px;">Rp {{ number_format($t->base_price, 0, ',', '.') }}</div>
            <a href="{{ route('booking.create') }}" style="margin-top:8px;text-align:center;padding:9px;border-radius:10px;background:var(--teal);color:#fff;text-decoration:none;font-weight:600;font-size:13px;">Booking Layanan</a>
        </div>
    @endforeach
</div>
@endsection