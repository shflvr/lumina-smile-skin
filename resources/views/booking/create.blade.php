@extends('layouts.clinic')

@section('title', 'Booking Janji — Lumina Smile and Skin')

@php
    // Inisial untuk avatar dokter: "drg. Nadia Putri" -> "NP"
    $initials = function (?string $name) {
        $clean = preg_replace('/^(drg?\.?)\s*/i', '', trim((string) $name));
        $parts = preg_split('/[\s,]+/', $clean, -1, PREG_SPLIT_NO_EMPTY);
        $a = mb_substr($parts[0] ?? '?', 0, 1);
        $b = mb_substr($parts[1] ?? '', 0, 1);
        return strtoupper($a . $b);
    };

    // Tentukan langkah awal wizard (berguna saat validasi server gagal)
    $startStep = 0;
    if ($errors->has('doctor_id') || $errors->has('treatment_id')) {
        $startStep = 0;
    } elseif ($errors->has('appointment_date') || $errors->has('slot_start_time') || session('error')) {
        $startStep = 1;
    } elseif ($errors->any()) {
        $startStep = 2;
    }
@endphp

@section('hero')
<section class="hero">
    <div>
        <span class="badge" style="background:var(--teal-soft);color:var(--ok-ink);">Dental &amp; Skin Clinic</span>
        <h1 class="display">Senyum sehat,<br><em>kulit bercahaya.</em></h1>
        <p class="lead">Reservasi dokter gigi dan spesialis kulit dalam hitungan menit. Pilih jadwal favoritmu, lalu pantau antrean langsung dari ponsel.</p>
        <div class="hero-cta">
            <a href="#booking" class="btn btn-primary">Booking Sekarang</a>
            <a href="{{ route('queue.lookup') }}" class="btn btn-ghost">Cek Antrean</a>
        </div>
        <div class="hero-stats">
            <div><b>{{ $doctors->count() }}</b><span>Dokter ahli</span></div>
            <div><b>{{ $treatments->count() }}</b><span>Layanan aktif</span></div>
            <div><b>Live</b><span>Pantau antrean</span></div>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="blob"></div>
        <div class="float-card fc-1"><span class="ico"><svg width="20" height="20"><use href="#i-calendar"/></svg></span><div>Pilih jam favoritmu<small>Slot real-time</small></div></div>
        <div class="float-card fc-2"><span class="ico peach"><svg width="20" height="20"><use href="#i-clock"/></svg></span><div>Antrean live<small>Estimasi waktu tunggu</small></div></div>
        <div class="float-card fc-3"><span class="ico"><svg width="20" height="20"><use href="#i-check"/></svg></span><div>Konfirmasi cepat<small>Tanpa antre di loket</small></div></div>
    </div>
</section>
@endsection

@section('content')

{{-- ============ Layanan ============ --}}
<section style="margin:-8px 0 0;">
    <div class="section-head">
        <div>
            <span class="eyebrow">Layanan kami</span>
            <h2 class="display">Perawatan untuk senyum &amp; kulitmu</h2>
        </div>
        <a href="{{ route('treatments.index') }}" class="btn btn-ghost btn-sm">Lihat semua</a>
    </div>
    <div class="grid-cards">
        @foreach ($treatments as $t)
            @php $isSkin = optional($t->specialization)->unit === 'skin'; @endphp
            <div class="card svc-card">
                <div class="svc-ico {{ $isSkin ? 'skin' : '' }}"><svg><use href="#{{ $isSkin ? 'i-sparkle' : 'i-smile' }}"/></svg></div>
                <h3>{{ $t->name }}</h3>
                <span class="badge {{ $isSkin ? 'badge-pending' : 'badge-confirmed' }}">{{ $isSkin ? 'Skin' : 'Dental' }}</span>
                @if ($t->requires_dp) <span class="badge badge-pending">Perlu DP</span> @endif
                <div class="svc-meta">
                    <span>{{ $t->duration_minutes }} menit</span>
                    <span class="svc-price">Rp {{ number_format($t->base_price, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ============ Dokter ============ --}}
<section style="margin-top:56px;">
    <div class="section-head">
        <div>
            <span class="eyebrow">Tim dokter</span>
            <h2 class="display">Ditangani dokter berpengalaman</h2>
        </div>
        <a href="{{ route('doctors.calendar') }}" class="btn btn-ghost btn-sm">Jadwal dokter</a>
    </div>
    <div class="grid-cards">
        @foreach ($doctors as $doctor)
            @php $isSkin = optional($doctor->specialization)->unit === 'skin'; @endphp
            <div class="card doc-card">
                <div class="avatar {{ $isSkin ? 'skin' : '' }}">{{ $initials(optional($doctor->user)->name) }}</div>
                <div>
                    <h3>{{ optional($doctor->user)->name }}</h3>
                    <span class="badge {{ $isSkin ? 'badge-pending' : 'badge-confirmed' }}">{{ optional($doctor->specialization)->name }}</span>
                    <p>{{ $doctor->bio }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ============ Wizard Booking ============ --}}
<section id="booking" style="margin-top:64px;scroll-margin-top:90px;">
    <div class="section-head" style="justify-content:center;text-align:center;">
        <div>
            <span class="eyebrow">Reservasi online</span>
            <h2 class="display">Booking dalam 3 langkah</h2>
        </div>
    </div>

    <form method="POST" action="{{ route('bookings.store') }}" id="bookingForm" class="card wizard" novalidate>
        @csrf
        <div class="wizard-head">
            @auth
                @if (auth()->user()->role === 'patient')
                    <div class="alert alert-success" style="margin:0;">Halo, {{ $prefill['full_name'] }}! Data dirimu sudah terisi otomatis.</div>
                @endif
            @endauth
            <div class="stepper">
                <div class="st current"><b>1</b><span>Layanan &amp; Dokter</span></div>
                <div class="st"><b>2</b><span>Jadwal</span></div>
                <div class="st"><b>3</b><span>Data Diri</span></div>
            </div>
        </div>

        <div id="wizardMsg" class="alert alert-error" role="alert"></div>

        <div class="wizard-body">
            {{-- Langkah 1 --}}
            <div class="step-pane active" data-pane="0">
                <p class="pane-title">Pilih layanan</p>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="treatment_id" value="" data-unit="" data-price="" data-dp="0" data-name="Konsultasi saja" @checked(!old('treatment_id'))>
                        <span class="box"><strong>Konsultasi saja</strong><small>Belum tahu perlu perawatan apa</small></span>
                    </label>
                    @foreach ($treatments as $t)
                        <label class="choice">
                            <input type="radio" name="treatment_id" value="{{ $t->id }}"
                                   data-unit="{{ optional($t->specialization)->unit }}"
                                   data-spec="{{ $t->specialization_id }}"
                                   data-price="{{ (int) $t->base_price }}"
                                   data-dp="{{ $t->requires_dp }}"
                                   data-name="{{ $t->name }}" @checked(old('treatment_id') == $t->id)>
                            <span class="box">
                                <strong>{{ $t->name }}</strong>
                                <small>{{ $t->duration_minutes }} menit @if($t->requires_dp) · Perlu DP @endif</small>
                                <span class="price">Rp {{ number_format($t->base_price, 0, ',', '.') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <p class="pane-title">Pilih dokter</p>
                <div class="choice-grid">
                    @foreach ($doctors as $doctor)
                        @php $isSkin = optional($doctor->specialization)->unit === 'skin'; @endphp
                        <label class="choice doc" data-unit="{{ optional($doctor->specialization)->unit }}" data-spec="{{ $doctor->specialization_id }}">
                            <input type="radio" name="doctor_id" value="{{ $doctor->id }}"
                                   data-fee="{{ (int) $doctor->consultation_fee }}"
                                   data-name="{{ optional($doctor->user)->name }}" @checked(old('doctor_id') == $doctor->id)>
                            <span class="box">
                                <span class="avatar {{ $isSkin ? 'skin' : '' }}">{{ $initials(optional($doctor->user)->name) }}</span>
                                <span>
                                    <strong>{{ optional($doctor->user)->name }}</strong>
                                    <small>{{ optional($doctor->specialization)->name }}</small>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Langkah 2 --}}
            <div class="step-pane" data-pane="1">
                <p class="pane-title">Pilih tanggal kunjungan</p>
                <div class="field" style="max-width:280px;">
                    <input class="input" type="date" name="appointment_date" id="appointment_date"
                           min="{{ $minDate }}" value="{{ old('appointment_date', $defaultDate) }}">
                </div>

                <p class="pane-title">Pilih jam</p>
                <div id="slotStatus" class="slot-note">Pilih dokter dan tanggal untuk memuat slot.</div>
                <div class="slots" id="slotsContainer"></div>
                <input type="hidden" name="slot_start_time" id="slot_start_time" value="{{ old('slot_start_time') }}">
            </div>

            {{-- Langkah 3 --}}
            <div class="step-pane" data-pane="2">
                <div class="grid-2">
                    <div class="field">
                        <label for="full_name">Nama lengkap pasien</label>
                        <input class="input" type="text" id="full_name" name="full_name" value="{{ old('full_name', $prefill['full_name']) }}" maxlength="120" autocomplete="name">
                    </div>
                    <div class="field">
                        <label for="phone">No. WhatsApp / telepon</label>
                        <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone', $prefill['phone']) }}" maxlength="30" autocomplete="tel" @readonly($prefill['locked'])>
                        @if ($prefill['locked'])
                            <span class="hint">Nomor terhubung ke akunmu.</span>
                        @endif
                    </div>
                </div>
                <div class="field" style="margin-top:14px;">
                    <label for="chief_complaint">Keluhan utama <span class="muted" style="font-weight:500;">(opsional)</span></label>
                    <textarea class="input" id="chief_complaint" name="chief_complaint" rows="3" maxlength="1000" placeholder="Contoh: karang gigi menumpuk / jerawat meradang">{{ old('chief_complaint') }}</textarea>
                </div>

                <div class="summary">
                    <dl>
                        <dt>Layanan</dt><dd id="sumTreatment">-</dd>
                        <dt>Dokter</dt><dd id="sumDoctor">-</dd>
                        <dt>Jadwal</dt><dd id="sumWhen">-</dd>
                        <dt>Estimasi biaya</dt><dd id="sumPrice">-</dd>
                    </dl>
                    <div id="dpNotice" class="alert alert-warn" style="display:none;margin:14px 0 0;">Layanan ini memerlukan DP sesuai kebijakan klinik. Resepsionis akan menghubungimu setelah booking.</div>
                    <p class="hint" style="margin:12px 0 0;">Slot ditahan 15 menit sampai resepsionis mengonfirmasi booking-mu.</p>
                </div>
            </div>
        </div>

        <div class="wizard-foot">
            <button type="button" class="btn btn-ghost" id="btnBack" style="visibility:hidden;">← Kembali</button>
            <div>
                <button type="button" class="btn btn-primary" id="btnNext">Lanjut →</button>
                <button type="submit" class="btn btn-peach" id="btnSubmit" style="display:none;">Konfirmasi Booking</button>
            </div>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const form = $('bookingForm');
    const panes = [...form.querySelectorAll('.step-pane')];
    const steps = [...form.querySelectorAll('.stepper .st')];
    const btnBack = $('btnBack'), btnNext = $('btnNext'), btnSubmit = $('btnSubmit'), msg = $('wizardMsg');
    const dateEl = $('appointment_date'), slotInput = $('slot_start_time');
    const slotsBox = $('slotsContainer'), slotStatus = $('slotStatus');
    const slotsUrl = @json(route('api.slots'));
    let current = 0;
    let slotReq = 0;

    const checked = (name) => form.querySelector('input[name="' + name + '"]:checked');
    const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
    const showMsg = (t) => { msg.textContent = t; msg.style.display = 'block'; };
    const hideMsg = () => { msg.style.display = 'none'; };

    function go(n, scroll) {
        current = n;
        panes.forEach((p, i) => p.classList.toggle('active', i === n));
        steps.forEach((s, i) => {
            s.classList.toggle('current', i === n);
            s.classList.toggle('done', i < n);
        });
        btnBack.style.visibility = n === 0 ? 'hidden' : 'visible';
        btnNext.style.display = n === panes.length - 1 ? 'none' : '';
        btnSubmit.style.display = n === panes.length - 1 ? '' : 'none';
        if (n === 2) fillSummary();
        hideMsg();
        if (scroll) $('booking').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso + 'T00:00:00');
        return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    function fillSummary() {
        const t = checked('treatment_id'), d = checked('doctor_id');
        $('sumTreatment').textContent = t ? t.dataset.name : '-';
        $('sumDoctor').textContent = d ? d.dataset.name : '-';
        $('sumWhen').textContent = formatDate(dateEl.value) + (slotInput.value ? ' · ' + slotInput.value : '');
        const price = t && t.dataset.price ? t.dataset.price : (d ? d.dataset.fee : null);
        $('sumPrice').textContent = price ? rupiah(price) : '-';
        $('dpNotice').style.display = t && t.dataset.dp === '1' ? 'block' : 'none';
    }

    // Filter dokter sesuai spesialisasi layanan (server juga memvalidasi hal yang sama)
    function filterDoctors() {
        const t = checked('treatment_id');
        const spec = t ? (t.dataset.spec || '') : '';
        form.querySelectorAll('.choice.doc').forEach((el) => {
            const hide = spec && el.dataset.spec !== spec;
            el.classList.toggle('is-hidden', !!hide);
            const input = el.querySelector('input');
            if (hide && input.checked) { input.checked = false; resetSlots(); }
        });
    }

    function resetSlots() {
        slotInput.value = '';
        slotsBox.innerHTML = '';
        slotStatus.textContent = 'Pilih dokter dan tanggal untuk memuat slot.';
    }

    async function loadSlots(restore) {
        const d = checked('doctor_id');
        const t0 = checked('treatment_id');
        const date = dateEl.value;
        const myReq = ++slotReq;
        const keep = restore ? slotInput.value : '';
        slotInput.value = '';
        slotsBox.innerHTML = '';

        if (!d || !date) { slotStatus.textContent = 'Pilih dokter dan tanggal untuk memuat slot.'; return; }

        slotStatus.textContent = 'Memuat slot...';
        for (let i = 0; i < 6; i++) { const s = document.createElement('div'); s.className = 'skeleton'; slotsBox.appendChild(s); }

        try {
            const res = await fetch(slotsUrl + '?doctor_id=' + encodeURIComponent(d.value) + '&date=' + encodeURIComponent(date) + (t0 && t0.value ? '&treatment_id=' + encodeURIComponent(t0.value) : ''), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (myReq !== slotReq) return;
            slotsBox.innerHTML = '';

            if (!data.slots || data.slots.length === 0) {
                slotStatus.textContent = data.reason || 'Tidak ada slot tersedia pada tanggal ini.';
                return;
            }
            slotStatus.textContent = 'Pilih salah satu jam:';
            data.slots.forEach((s) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'slot-btn';
                btn.textContent = s.time;
                btn.disabled = !s.available;
                btn.addEventListener('click', () => {
                    slotsBox.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    slotInput.value = s.time;
                    hideMsg();
                });
                slotsBox.appendChild(btn);
                if (keep && keep === s.time && s.available) { btn.classList.add('active'); slotInput.value = s.time; }
            });
        } catch (e) {
            if (myReq !== slotReq) return;
            slotsBox.innerHTML = '';
            slotStatus.textContent = 'Gagal memuat slot. Periksa koneksi lalu coba lagi.';
        }
    }

    function validate(step) {
        if (step === 0 && !checked('doctor_id')) { showMsg('Pilih dokter terlebih dahulu.'); return false; }
        if (step === 1) {
            if (!dateEl.value) { showMsg('Pilih tanggal kunjungan.'); return false; }
            if (!slotInput.value) { showMsg('Pilih salah satu jam yang tersedia.'); return false; }
        }
        if (step === 2) {
            if (!$('full_name').value.trim()) { showMsg('Nama lengkap wajib diisi.'); return false; }
            if (!$('phone').value.trim()) { showMsg('Nomor WhatsApp / telepon wajib diisi.'); return false; }
        }
        return true;
    }

    btnNext.addEventListener('click', () => { if (validate(current)) go(current + 1, true); });
    btnBack.addEventListener('click', () => go(current - 1, true));
    form.addEventListener('submit', (e) => {
        if (!validate(0)) { e.preventDefault(); go(0, true); return; }
        if (!validate(1)) { e.preventDefault(); go(1, true); return; }
        if (!validate(2)) { e.preventDefault(); return; }
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Memproses...';
    });

    form.querySelectorAll('input[name="treatment_id"]').forEach((r) => r.addEventListener('change', () => { filterDoctors(); if (checked('doctor_id') && dateEl.value) loadSlots(false); }));
    form.querySelectorAll('input[name="doctor_id"]').forEach((r) => r.addEventListener('change', () => loadSlots(false)));
    dateEl.addEventListener('change', () => loadSlots(false));

    filterDoctors();
    const startStep = {{ $startStep }};
    go(startStep, false);
    if (checked('doctor_id') && dateEl.value) loadSlots(true);
})();
</script>
@endpush
