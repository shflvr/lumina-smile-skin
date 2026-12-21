@extends('layouts.clinic')

@section('title', 'Konsultasi Dokter — Lumina Smile and Skin')

@push('styles')
<style>
    table { width:100%; border-collapse:collapse; font-size:13px; }
    th, td { padding:12px 10px; border-bottom:1px solid var(--border); text-align:left; vertical-align:top; }
    th { background:#F8FAFA; color:var(--muted); font-size:12px; }
    .form-stack { display:flex; flex-direction:column; gap:6px; min-width:250px; }
    input[type="text"], input[type="date"] {
        padding:7px 9px; border:1px solid var(--border); border-radius:8px; font-size:12px; color:var(--ink);
    }
    button {
        padding:7px 11px; border-radius:8px; border:1px solid var(--border);
        font-size:12px; font-weight:700; cursor:pointer; width:fit-content;
    }
    .btn-start { background:var(--teal-soft); color:var(--ok-ink); border-color:#BFEAE3; }
    .btn-done { background:var(--teal); color:#fff; border-color:var(--teal); }
    .btn-done:hover { background:var(--teal-hover); }
</style>
@endpush

@section('content')
<h1 style="margin:0 0 6px;font-size:26px;">Daftar Pasien Dokter</h1>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 18px;">
    <p style="margin:0;color:var(--muted);font-size:14px;">Mulai konsultasi, catat diagnosis, resep, dan jadwal kontrol berikutnya. Menampilkan pasien Anda tanggal <strong>{{ $date }}</strong>.</p>
    <form method="GET" action="{{ route('doctor.queue') }}" style="display:flex;gap:6px;">
        <input type="date" name="date" value="{{ $date }}" style="padding:8px 10px;border:1px solid var(--border);border-radius:10px;">
        <button type="submit" class="btn-done" style="padding:8px 12px;">Tampilkan</button>
    </form>
</div>

<div class="card" style="overflow-x:auto;">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pasien</th>
                <th>Treatment &amp; Keluhan</th>
                <th>Status</th>
                <th>Catatan &amp; Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($appointments as $a)
                @php $note = $a->consultationNote; @endphp
                <tr>
                    <td><strong>{{ $a->booking_code }}</strong></td>
                    <td>
                        @if ($a->patient)
                            <a href="{{ route('patients.show', $a->patient_id) }}" style="color:var(--teal);text-decoration:none;font-weight:600;">{{ $a->patient->full_name }}</a>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        {{ optional($a->treatment)->name ?? '-' }}<br>
                        <span style="color:var(--muted);">{{ $a->chief_complaint ?? '-' }}</span>
                    </td>
                    <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                    <td>
                        <div class="form-stack">
                            @if ($note)
                                <div style="background:#F8FAFA;padding:8px 10px;border-radius:8px;">
                                    <div><strong>Diagnosis:</strong> {{ $note->diagnosis_summary }}</div>
                                    @if ($note->prescription_note)<div><strong>Resep/Catatan:</strong> {{ $note->prescription_note }}</div>@endif
                                    @if ($note->follow_up_date)<div><strong>Kontrol:</strong> {{ optional($note->follow_up_date)->format('Y-m-d') ?? $note->follow_up_date }}</div>@endif
                                </div>
                            @endif

                            @if ($a->status === 'checked_in')
                                <form method="POST" action="{{ route('doctor.start', $a) }}">
                                    @csrf
                                    <button type="submit" class="btn-start">Mulai Konsultasi</button>
                                </form>
                            @endif

                            @if ($a->status === 'in_consultation')
                                <form method="POST" action="{{ route('doctor.complete', $a) }}" class="form-stack">
                                    @csrf
                                    <input type="text" name="diagnosis" value="{{ old('diagnosis', optional($note)->diagnosis_summary) }}" placeholder="Diagnosis (wajib)" required>
                                    <input type="text" name="prescription" value="{{ old('prescription', optional($note)->prescription_note) }}" placeholder="Resep (opsional)">
                                    <input type="text" name="notes" placeholder="Catatan tambahan (opsional)">
                                    <input type="date" name="follow_up_date" value="{{ old('follow_up_date', optional(optional($note)->follow_up_date)->format('Y-m-d')) }}">
                                    <button type="submit" class="btn-done">Simpan &amp; Selesai</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada pasien di antrean dokter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection