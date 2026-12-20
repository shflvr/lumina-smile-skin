@extends('layouts.clinic')
@section('title', 'Estimasi Waiting Time — Lumina Smile and Skin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Estimasi Waiting Time</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;">Perkiraan waktu tunggu berdasarkan durasi layanan di antrean dokter.</p>
    </div>
    <form method="GET" action="{{ route('waiting.time') }}" style="display:flex;gap:8px;">
        <input type="date" name="date" value="{{ $date }}" style="padding:8px 12px;border:1px solid var(--border);border-radius:10px;">
        <button type="submit" style="padding:8px 14px;border:0;border-radius:10px;background:var(--teal);color:#fff;font-weight:700;cursor:pointer;">Cek</button>
    </form>
</div>

@forelse ($queue as $doctorId => $items)
    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin:0 0 10px;">{{ optional(optional($items->first()->doctor)->user)->name }}</h3>
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead><tr style="background:#F8FAFA;color:var(--muted);"><th style="padding:9px;text-align:left;">No.</th><th style="padding:9px;text-align:left;">Pasien</th><th style="padding:9px;text-align:left;">Jam Slot</th><th style="padding:9px;text-align:left;">Status</th><th style="padding:9px;text-align:left;">Estimasi Tunggu</th></tr></thead>
            <tbody>
                @foreach ($items as $a)
                    @php $est = $estimates[$a->id]; @endphp
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:9px;">#{{ $loop->iteration }}</td>
                        <td style="padding:9px;"><strong>{{ optional($a->patient)->full_name }}</strong></td>
                        <td style="padding:9px;">{{ substr((string)$a->slot_start_time,0,5) }}</td>
                        <td style="padding:9px;"><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                        <td style="padding:9px;"><strong>{{ $est['wait_minutes'] === 0 ? 'Sedang / Siap Dipanggil' : "~{$est['wait_minutes']} menit" }}</strong> <span style="color:var(--muted);">(durasi {{ $est['duration'] }} mnt)</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <div class="card">Tidak ada antrean aktif pada tanggal {{ $date }}.</div>
@endforelse
@endsection