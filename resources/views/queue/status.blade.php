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

    {{-- Pembayaran QRIS --}}
    @php
        $payStatus = $data['payment_status'];
        $canPay = $payStatus && in_array($payStatus, ['unpaid', 'failed'], true) && !$data['ended'];
    @endphp
    @if ($canPay)
        <div class="card" id="bayar" style="margin-top:18px;">
            <h3 style="margin:0 0 4px;font-size:16px;">Bayar dengan QRIS</h3>
            <p class="hint" style="margin:0 0 14px;">Tagihan kunjungan Anda</p>
            <div style="font-size:30px;font-weight:800;color:var(--teal);margin-bottom:14px;">Rp {{ number_format($data['payment_amount'], 0, ',', '.') }}</div>

            @if ($qris)
                @if ($qris['demo'])
                    <div class="alert alert-warn">Mode debug: ini gambar QRIS <strong>contoh</strong>. Simpan QRIS asli klinik di <code>public/images/qris.png</code> agar pasien melihat QR yang benar.</div>
                @endif
                <div style="text-align:center;">
                    <img src="{{ $qris['url'] }}" alt="QRIS Lumina Smile &amp; Skin" style="max-width:260px;width:100%;border:1px solid var(--border);border-radius:14px;background:#fff;padding:8px;">
                    <p class="hint" style="margin:8px 0 0;">Merchant: <strong>Lumina Smile &amp; Skin</strong> · <a href="{{ $qris['url'] }}" download="qris-lumina">Unduh QR</a></p>
                </div>
                <ol style="margin:16px 0;padding-left:20px;font-size:14px;line-height:1.7;color:var(--ink);">
                    <li>Buka aplikasi bank atau e-wallet (GoPay, OVO, DANA, ShopeePay, dll), pilih <strong>Scan / Bayar QRIS</strong>.</li>
                    <li>Scan kode di atas dan masukkan nominal <strong>tepat Rp {{ number_format($data['payment_amount'], 0, ',', '.') }}</strong>.</li>
                    <li>Simpan bukti pembayaran, lalu tekan tombol di bawah.</li>
                    <li>Resepsionis akan memverifikasi dan menandai pembayaran Anda lunas.</li>
                </ol>
                <form method="POST" action="{{ route('queue.pay', $data['booking_code']) }}" onsubmit="this.querySelector('button').disabled=true;">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="width:100%;">Saya sudah membayar</button>
                </form>
                <p class="hint" style="margin:10px 0 0;">Belum bisa bayar online? Anda juga dapat membayar tunai / transfer di meja resepsionis saat check-in.</p>
            @else
                <div class="alert alert-warn" style="margin:0;">Pembayaran dilakukan langsung di meja resepsionis saat check-in.</div>
            @endif
        </div>
    @elseif ($payStatus === 'pending')
        <div class="alert alert-warn" id="bayar" style="margin-top:18px;">Pembayaran Anda sudah dilaporkan dan <strong>menunggu verifikasi resepsionis</strong>. Halaman ini diperbarui otomatis saat sudah lunas.</div>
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
    const initialPay = @json($data['payment_status']);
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
            if (d.status !== initialStatus || d.payment_status !== initialPay) { location.reload(); return; }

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
