@extends('layouts.clinic')
@section('title', 'Profil Pasien — Lumina Smile and Skin')

@section('content')
<div class="card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <span class="badge badge-confirmed">{{ $patient->medical_record_no }}</span>
        <h1 style="margin:8px 0 4px;font-size:26px;">{{ $patient->full_name }}</h1>
        <div style="font-size:14px;color:var(--muted);">
            Telp: {{ $patient->phone }} · Gender: {{ $patient->gender ?? '-' }} · Lahir: {{ $patient->birth_date ?? '-' }}
        </div>
    </div>
    @unless ($withMedical)
        <div style="text-align:right;">
            <div style="font-size:12px;color:var(--muted);">Total Transaksi Lunas</div>
            <div style="font-size:24px;font-weight:800;color:var(--teal);">Rp {{ number_format($totalSpent, 0, ',', '.') }}</div>
        </div>
    @endunless
</div>

<div class="card" style="overflow-x:auto;">
    <h2 style="margin:0 0 12px;font-size:18px;">{{ $withMedical ? 'Riwayat Kunjungan & Catatan Medis' : 'Riwayat Kunjungan' }}</h2>
    @if ($withMedical)
        <p style="margin:0 0 12px;font-size:12px;color:var(--muted);">Akses Anda ke data medis ini dicatat dalam log audit klinik.</p>
    @endif
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
            <tr style="background:#F8FAFA;color:var(--muted);">
                <th style="padding:10px;text-align:left;">Kode</th>
                <th style="padding:10px;text-align:left;">Tanggal</th>
                <th style="padding:10px;text-align:left;">Dokter &amp; Layanan</th>
                <th style="padding:10px;text-align:left;">Status</th>
                @if ($withMedical)
                    <th style="padding:10px;text-align:left;">Diagnosis &amp; Resep</th>
                @else
                    <th style="padding:10px;text-align:left;">Pembayaran</th>
                    <th style="padding:10px;text-align:left;">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($appointments as $a)
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px;"><strong>{{ $a->booking_code }}</strong></td>
                    <td style="padding:10px;">{{ \Carbon\Carbon::parse($a->appointment_date)->format('Y-m-d') }} · {{ substr((string)$a->slot_start_time,0,5) }}</td>
                    <td style="padding:10px;">{{ optional(optional($a->doctor)->user)->name }}<br><span style="color:var(--muted);">{{ optional($a->treatment)->name ?? 'Konsultasi' }}</span></td>
                    <td style="padding:10px;"><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                    @if ($withMedical)
                        <td style="padding:10px;">
                            {{ optional($a->consultationNote)->diagnosis_summary ?? '-' }}
                            @if (optional($a->consultationNote)->prescription_note)
                                <br><span style="color:var(--muted);">Resep: {{ $a->consultationNote->prescription_note }}</span>
                            @endif
                        </td>
                    @else
                        <td style="padding:10px;">{{ optional($a->payment)->status ?? '-' }}</td>
                        <td style="padding:10px;">
                            <a href="{{ route('appointments.reminder', $a) }}" class="badge" style="text-decoration:none;">Reminder WA</a>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $withMedical ? 5 : 6 }}" style="padding:12px;">Belum ada riwayat kunjungan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection