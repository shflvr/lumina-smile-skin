@extends('layouts.clinic')

@section('title', 'Ubah Jadwal — Lumina Smile and Skin')

@section('content')
@php $current = $appointment->appointment_date->copy()->locale('id')->translatedFormat('l, d F Y'); @endphp
<div style="max-width:720px;margin:0 auto;">
    <a href="{{ route('patient.home') }}" class="muted" style="font-size:13px;font-weight:700;text-decoration:none;">← Kembali ke Akun Saya</a>
    <h1 class="display" style="margin:10px 0 6px;font-size:32px;">Ubah jadwal</h1>
    <p class="muted" style="margin:0 0 20px;">{{ optional(optional($appointment->doctor)->user)->name }} · {{ optional($appointment->treatment)->name ?? 'Konsultasi' }}</p>

    <div class="alert alert-warn">Jadwal saat ini: <strong>{{ $current }}, {{ substr((string) $appointment->slot_start_time, 0, 5) }}</strong> (kode {{ $appointment->booking_code }})</div>

    <form method="POST" action="{{ route('patient.reschedule', $appointment) }}" class="card" id="rsForm">
        @csrf
        <div class="field" style="max-width:280px;">
            <label for="appointment_date">Tanggal baru</label>
            <input class="input" type="date" id="appointment_date" name="appointment_date" min="{{ $minDate }}" value="{{ old('appointment_date', $appointment->appointment_date->toDateString()) }}" required>
        </div>

        <p class="pane-title" style="margin-top:22px;">Pilih jam baru</p>
        <div id="slotStatus" class="slot-note">Memuat slot...</div>
        <div class="slots" id="slotsContainer"></div>
        <input type="hidden" name="slot_start_time" id="slot_start_time" value="{{ old('slot_start_time') }}">

        <div style="margin-top:24px;display:flex;gap:10px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary" id="btnSave" disabled>Simpan jadwal baru</button>
            <a href="{{ route('patient.home') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const dateEl = document.getElementById('appointment_date');
    const slotInput = document.getElementById('slot_start_time');
    const box = document.getElementById('slotsContainer');
    const status = document.getElementById('slotStatus');
    const save = document.getElementById('btnSave');
    const base = @json(route('api.slots'));
    const doctorId = @json($appointment->doctor_id);
    const treatmentId = @json($appointment->treatment_id ?? '');
    const apptId = @json($appointment->id);
    let req = 0;

    async function load() {
        const my = ++req;
        slotInput.value = ''; save.disabled = true; box.innerHTML = '';
        status.textContent = 'Memuat slot...';
        try {
            const res = await fetch(base + '?doctor_id=' + doctorId + '&date=' + encodeURIComponent(dateEl.value) + '&treatment_id=' + treatmentId + '&exclude_appointment_id=' + apptId, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (my !== req) return;
            if (!data.slots || !data.slots.length) { status.textContent = data.reason || 'Tidak ada slot pada tanggal ini.'; return; }
            status.textContent = 'Pilih salah satu jam:';
            data.slots.forEach((s) => {
                const b = document.createElement('button');
                b.type = 'button'; b.className = 'slot-btn'; b.textContent = s.time; b.disabled = !s.available;
                b.addEventListener('click', () => {
                    box.querySelectorAll('.slot-btn').forEach((x) => x.classList.remove('active'));
                    b.classList.add('active'); slotInput.value = s.time; save.disabled = false;
                });
                box.appendChild(b);
            });
        } catch (e) {
            if (my === req) status.textContent = 'Gagal memuat slot. Coba lagi.';
        }
    }
    dateEl.addEventListener('change', load);
    load();
})();
</script>
@endpush
