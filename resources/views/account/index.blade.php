@extends('layouts.clinic')

@section('title', 'Akun Saya — Lumina Smile and Skin')

@php
    $statusLabel = [
        'pending' => 'Menunggu konfirmasi', 'confirmed' => 'Terkonfirmasi', 'checked_in' => 'Sudah check-in',
        'in_consultation' => 'Sedang konsultasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'no_show' => 'Tidak hadir',
    ];
    $payLabel = [
        'unpaid' => 'Belum dibayar', 'pending' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'refunded' => 'Dikembalikan', 'failed' => 'Gagal',
    ];
    $dateLabel = fn ($d) => $d->copy()->locale('id')->translatedFormat('l, d F Y');
@endphp

@section('content')
<div style="margin-bottom:22px;">
    <span class="eyebrow">Akun saya</span>
    <h1 class="display" style="margin:0;font-size:34px;">Halo, {{ \Illuminate\Support\Str::of($patient->full_name)->explode(' ')->first() }} 👋</h1>
</div>

<div class="acct-grid">
    {{-- Kolom kiri --}}
    <aside style="display:grid;gap:16px;">
        <div class="card profile-card">
            <div class="avatar">{{ strtoupper(mb_substr($patient->full_name, 0, 1)) }}</div>
            <h3 style="margin:0;">{{ $patient->full_name }}</h3>
            <p class="muted" style="margin:4px 0 14px;font-size:13px;">{{ $patient->phone }}</p>
            <span class="badge">No. RM: {{ $patient->medical_record_no }}</span>
            <div style="margin-top:18px;"><a href="{{ route('booking.create') }}#booking" class="btn btn-primary" style="width:100%;">+ Booking Baru</a></div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 12px;font-size:15px;">Jadwal kontrol</h3>
            @forelse ($followUps as $f)
                <div class="note-box" style="margin-top:0;margin-bottom:10px;">
                    <strong>{{ $dateLabel($f->follow_up_date) }}</strong><br>
                    <span class="muted">{{ optional(optional(optional($f->appointment)->doctor)->user)->name }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0;font-size:13px;">Belum ada jadwal kontrol dari dokter.</p>
            @endforelse
        </div>
    </aside>

    {{-- Kolom kanan --}}
    <div style="display:grid;gap:20px;">
        <div class="card">
            <h2 style="margin:0 0 14px;font-size:20px;">Janji temu mendatang</h2>

            @forelse ($upcoming as $a)
                @php $mod = $canModify[$a->id] ?? false; @endphp
                <div class="appt-card">
                    <div class="appt-top">
                        <div>
                            <div class="appt-date">{{ $dateLabel($a->appointment_date) }} · {{ substr((string) $a->slot_start_time, 0, 5) }}</div>
                            <p class="appt-meta">{{ optional(optional($a->doctor)->user)->name }} · {{ optional($a->treatment)->name ?? 'Konsultasi' }}</p>
                            <p class="appt-meta" style="margin-top:2px;">Kode: <strong>{{ $a->booking_code }}</strong> @if (isset($numbers[$a->id])) · Antrean #{{ $numbers[$a->id] }} @endif</p>
                        </div>
                        <div style="text-align:right;display:grid;gap:6px;justify-items:end;">
                            <span class="badge badge-{{ $a->status }}">{{ $statusLabel[$a->status] ?? $a->status }}</span>
                            @if ($a->payment)
                                <span class="badge badge-{{ $a->payment->status }}">{{ $payLabel[$a->payment->status] ?? $a->payment->status }} · Rp {{ number_format($a->payment->amount, 0, ',', '.') }}</span>
                                @if (in_array($a->payment->status, ['unpaid', 'failed'], true))
                                    <a href="{{ route('queue.status', $a->booking_code) }}#bayar" class="btn btn-primary btn-sm">Bayar QRIS</a>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="appt-actions">
                        <a class="btn btn-primary btn-sm" href="{{ route('queue.status', $a->booking_code) }}">Lihat antrean live</a>
                        @if ($mod)
                            <a class="btn btn-ghost btn-sm" href="{{ route('patient.reschedule.form', $a) }}">Ubah jadwal</a>
                            <form method="POST" action="{{ route('patient.cancel', $a) }}" onsubmit="return confirm('Batalkan booking {{ $a->booking_code }}?');">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                            </form>
                        @endif
                    </div>
                    @if (!$mod && in_array($a->status, ['pending', 'confirmed'], true))
                        <p class="hint" style="margin:10px 0 0;">Perubahan jadwal online ditutup {{ $minHours }} jam sebelum janji. Hubungi klinik bila perlu bantuan.</p>
                    @endif
                </div>
            @empty
                <div class="empty">
                    Belum ada janji temu mendatang.<br>
                    <a href="{{ route('booking.create') }}#booking" class="btn btn-primary btn-sm" style="margin-top:12px;">Buat booking</a>
                </div>
            @endforelse
        </div>

        <div class="card">
            <h2 style="margin:0 0 14px;font-size:20px;">Riwayat kunjungan</h2>

            @forelse ($history as $a)
                <details class="appt-card">
                    <summary>
                        <div class="appt-top">
                            <div>
                                <div class="appt-date">{{ $dateLabel($a->appointment_date) }}</div>
                                <p class="appt-meta">{{ optional(optional($a->doctor)->user)->name }} · {{ optional($a->treatment)->name ?? 'Konsultasi' }}</p>
                            </div>
                            <span class="badge badge-{{ $a->status }}">{{ $statusLabel[$a->status] ?? $a->status }}</span>
                        </div>
                    </summary>
                    @if ($a->consultationNote)
                        <div class="note-box">
                            <strong>Diagnosis / ringkasan</strong><br>{{ $a->consultationNote->diagnosis_summary ?: '-' }}
                            <br><br><strong>Catatan resep</strong><br>{{ $a->consultationNote->prescription_note ?: '-' }}
                            @if ($a->consultationNote->follow_up_date)
                                <br><br><strong>Kontrol berikutnya:</strong> {{ $dateLabel($a->consultationNote->follow_up_date) }}
                            @endif
                        </div>
                    @else
                        <div class="note-box muted">Belum ada catatan dokter untuk kunjungan ini.</div>
                    @endif
                    <p class="hint" style="margin:10px 0 0;">Kode: {{ $a->booking_code }}@if($a->payment) · {{ $payLabel[$a->payment->status] ?? $a->payment->status }} · Rp {{ number_format($a->payment->amount, 0, ',', '.') }}@endif</p>
                </details>
            @empty
                <div class="empty">Riwayat kunjungan akan muncul di sini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
