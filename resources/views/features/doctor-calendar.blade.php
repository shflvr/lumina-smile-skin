@extends('layouts.clinic')
@section('title', 'Kalender Dokter — Lumina Smile and Skin')

@section('content')
@php $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']; @endphp
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Kalender Praktik Dokter</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;">Lihat jadwal mingguan praktik dokter berdasarkan hari dan tanggal.</p>
    </div>
    <form method="GET" action="{{ route('doctors.calendar') }}" style="display:flex;gap:8px;align-items:center;">
        <input type="date" name="date" value="{{ $date }}" style="padding:8px 12px;border:1px solid var(--border);border-radius:10px;">
        <button type="submit" style="padding:8px 14px;border:0;border-radius:10px;background:var(--teal);color:#fff;font-weight:700;cursor:pointer;">Tampilkan</button>
    </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:16px;">
    @foreach ($doctors as $doc)
        @php
            $exc = $doc->scheduleExceptions->first();
        @endphp
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:start;gap:8px;">
                <div>
                    <h3 style="margin:0;font-size:17px;">{{ optional($doc->user)->name }}</h3>
                    <div style="font-size:13px;color:var(--muted);">{{ optional($doc->specialization)->name }} · {{ $doc->default_room }}</div>
                </div>
                @if ($exc && $exc->type === 'off')
                    <span class="badge badge-cancelled">Libur</span>
                @endif
            </div>

            <div style="margin:12px 0 0;padding-top:10px;border-top:1px solid var(--border);font-size:13px;">
                <strong>Jadwal Rutin:</strong>
                <ul style="margin:6px 0 0;padding-left:18px;color:var(--muted);">
                    @forelse ($doc->schedules as $s)
                        <li>{{ $days[$s->day_of_week] }}: {{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</li>
                    @empty
                        <li>Belum ada jadwal.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endforeach
</div>
@endsection