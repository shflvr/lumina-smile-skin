@extends('layouts.clinic')

@section('title', 'Status Antrean ' . $data['booking_code'] . ' — Lumina Smile and Skin')

@php
    $payLabel = ['unpaid' => 'Belum dibayar', 'pending' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'refunded' => 'Dikembalikan', 'failed' => 'Gagal'];
    $heroClass = $data['ended'] || $data['status'] === 'completed' ? 'is-ended' : ($data['status'] === 'pending' ? 'is-pending' : '');
    $live = !$data['ended'] && $data['status'] !== 'completed';
@endphp

@section('content')
<div class="status-wrap">
    <div class="status-hero {{ $heroClass }}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;position:relative;z-index:1;">
            <span class="code">{{ $data['booking_code'] }}</span>
            @if ($live)<span class="live-dot">LIVE</span>@endif
        </div>
        <h1 class="display" data-bind="headline">{{ $data['headline'] }}</h1>
        <p data-bind="sub">{{ $data['sub'] }}</p>
    </div>

    {{-- Angka antrean: hanya relevan saat booking sudah masuk antrean aktif --}}
    @if ($data['in_queue'])
        <div class="metrics" id="metrics">
            <div class="metric"><b data-bind="queue_number">#{{ $data['queue_number'] }}</b><span>Nomor antrean Anda</span></div>
            <div class="metric">
                <b data-bind="serving">{{ $data['serving_number'] ? '#' . $data['serving_number'] : '—' }}</b>
                <span>Sedang dilayani</span>
            </div>
            <div class="metric">
                <b data-bind="wait">
                    @if ($data['my_turn']) Sekarang
                    @elseif ($data['is_today']) ~{{ $data['wait_minutes'] }}<small style="font-size:16px;"> mnt</small>
                    @else — @endif
                </b>
                <span>
                    @if ($data['eta']) Perkiraan dipanggil <span data-bind="eta">{{ $data['eta'] }}</span>
                    @else Estimasi tunggu @endif
                </span>
            </div>
        </div>
        <p class="hint" style="text-align:center;margin:10px 0 0;">
            Pasien di depan Anda: <strong data-bind="ahead">{{ $data['ahead'] }}</strong> · Estimasi dihitung dari durasi layanan dan dapat bergeser.
        </p>
    @endif

    <div class="card" style="margin-top:18px;">
        <h3 style="margin:0 0 18px;font-size:16px;">Progres kunjungan</h3>
        @if ($data['ended'])
            <div class="alert alert-error" style="margin:0;">{{ $data['headline'] }}. {{ $data['sub'] }}</div>
        @else
            <ol class="timeline">
                @foreach ($steps as $i => $s)
                    @php $cls = $i < $data['step'] ? 'done' : ($i === $data['step'] ? 'current' : ''); @endphp
                    <li class="{{ $cls }}">
                        <span class="dot">@if ($i < $data['step'])<svg width="16" height="16"><use href="#i-check"/></svg>@else{{ $i + 1 }}@endif</span>
                        <div><strong>{{ $s['label'] }}</strong><small>{{ $s['hint'] }}</small></div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    <div class="card" style="margin-top:18px;">
        <h3 style="margin:0 0 16px;font-size:16px;">Detail kunjungan</h3>
        <dl class="detail-list">
            <dt>Pasien</dt><dd>{{ $data['patient_name'] }}</dd>
            <dt>Jadwal</dt><dd>{{ $data['date_label'] }}, {{ $data['time'] }}</dd>
            <dt>Dokter</dt><dd>{{ $data['doctor'] }}</dd>
            <dt>Ruangan</dt><dd>{{ $data['room'] ?: '-' }}</dd>
            <dt>Layanan</dt><dd>{{ $data['treatment'] }}</dd>
            @if ($data['payment_status'])
                <dt>Pembayaran</dt>
                <dd><span class="badge badge-{{ $data['payment_status'] }}">{{ $payLabel[$data['payment_status']] ?? $data['payment_status'] }}</span>
                    @if ($data['payment_amount']) · Rp {{ number_format($data['payment_amount'], 0, ',', '.') }} @endif</dd>
            @endif
        </dl>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;justify-content:center;">
        <button type="button" class="btn btn-ghost btn-sm" id="copyLink">Salin tautan antrean</button>
        @if ($isOwner)
            <a href="{{ route('patient.home') }}" class="btn btn-ghost btn-sm">Akun Saya</a>
        @else
            <a href="{{ route('register') }}" class="btn btn-ghost btn-sm">Daftar untuk kelola jadwal</a>
        @endif
        <a href="{{ route('booking.create') }}" class="btn btn-ghost btn-sm">Beranda</a>
    </div>

    @if ($live)
        <p class="hint" style="text-align:center;margin-top:14px;">Diperbarui otomatis · terakhir <span data-bind="updated_at">{{ now()->format('H:i:s') }}</span></p>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const url = @json(route('api.queue.status', $data['booking_code']));
    const initialStatus = @json($data['status']);
    const live = @json($live);
    const set = (key, val) => document.querySelectorAll('[data-bind="' + key + '"]').forEach((el) => { el.textContent = val; });

    document.getElementById('copyLink')?.addEventListener('click', async (e) => {
        try { await navigator.clipboard.writeText(location.href); e.target.textContent = 'Tautan disalin ✓'; }
        catch (_) { window.prompt('Salin tautan ini:', location.href); }
    });

    if (!live) return;

    async function poll() {
        if (document.hidden) return;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const d = await res.json();

            // Status berubah (mis. dikonfirmasi / check-in / dipanggil): muat ulang agar seluruh tampilan sinkron.
            if (d.status !== initialStatus) { location.reload(); return; }

            set('ahead', d.ahead);
            set('serving', d.serving_number ? '#' + d.serving_number : '—');
            set('eta', d.eta || '');
            if (d.in_queue && d.is_today && !d.my_turn) set('wait', '~' + d.wait_minutes + ' mnt');
            set('sub', d.sub);
            set('updated_at', d.updated_at);
        } catch (_) { /* abaikan; coba lagi pada interval berikutnya */ }
    }

    setInterval(poll, 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
})();
</script>
@endpush
