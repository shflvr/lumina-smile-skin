@extends('layouts.clinic')

@section('title', 'Antrean Resepsionis — Lumina Smile and Skin')

@push('styles')
<style>
    .stats { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin-bottom:18px; }
    @media (max-width:900px) { .stats { grid-template-columns:repeat(2,1fr); } }
    .stat-box { background:#fff; border:1px solid var(--border); border-radius:14px; padding:14px; }
    .stat-box:first-child { background:var(--peach-soft); border-color:#F7D3C9; }
    .stat-num { font-size:24px; font-weight:800; color:var(--teal); }
    table { width:100%; border-collapse:collapse; font-size:13px; }
    th, td { padding:11px 10px; border-bottom:1px solid var(--border); text-align:left; vertical-align:top; }
    th { background:#F8FAFA; color:var(--muted); font-size:12px; }
    .actions { display:flex; flex-wrap:wrap; gap:6px; }
    .actions button, .link-btn {
        padding:6px 9px; border-radius:8px; border:1px solid var(--border);
        background:#fff; font-size:12px; font-weight:600; cursor:pointer; color:var(--ink);
    }
    .btn-ok { background:var(--ok-bg); color:var(--ok-ink); border-color:#BFEAE3; }
    .btn-warn { background:var(--err-bg); color:var(--err-ink); border-color:#F7CFC6; }
    .modal-backdrop {
        position:fixed; inset:0; background:rgba(47,62,62,.45);
        display:none; align-items:center; justify-content:center; padding:20px; z-index:50;
    }
    .modal-backdrop.open { display:flex; }
</style>
@endpush

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
    <div>
        <h1 style="margin:0;font-size:26px;">Antrean Resepsionis</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:14px;"></p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <form method="GET" action="{{ route('reception.queue') }}" style="display:flex;gap:6px;align-items:center;">
            <input type="date" name="date" value="{{ $date }}" style="padding:8px 10px;border-radius:10px;border:1px solid var(--border);background:#fff;color:var(--ink);">
            <button type="submit" style="padding:8px 12px;border-radius:10px;border:0;background:var(--teal);color:#fff;font-weight:700;cursor:pointer;">Tampilkan</button>
        </form>
        @if ($mode !== 'upcoming')
            <a href="{{ route('reception.queue') }}" class="link-btn" style="text-decoration:none;display:inline-block;">Mendatang &amp; belum selesai</a>
        @endif
        @if ($mode !== 'all')
            <a href="{{ route('reception.queue', ['date' => 'all']) }}" class="link-btn" style="text-decoration:none;display:inline-block;">Semua tanggal</a>
        @endif
        <select id="statusFilter" style="padding:9px 12px;border-radius:10px;border:1px solid var(--border);background:#fff;color:var(--ink);">
            <option value="all">Semua Status</option>
            <option value="pending">pending</option>
            <option value="confirmed">confirmed</option>
            <option value="checked_in">checked_in</option>
            <option value="in_consultation">in_consultation</option>
            <option value="completed">completed</option>
            <option value="cancelled">cancelled</option>
            <option value="no_show">no_show</option>
        </select>
    </div>
</div>

<p style="margin:0 0 12px;color:var(--muted);font-size:13px;">
    @if ($mode === 'date') Menampilkan booking tanggal <strong>{{ $date }}</strong>.
    @elseif ($mode === 'all') Menampilkan semua tanggal (maksimal {{ $limit }} booking terbaru).
    @else 
    @endif
    @if ($appointments->count() >= $limit) <strong>Daftar dibatasi {{ $limit }} baris — persempit dengan memilih tanggal.</strong> @endif
</p>

<div class="stats" id="summaryStats">
    @foreach (['pending','confirmed','checked_in','in_consultation','completed'] as $st)
        <div class="stat-box">
            <div style="font-size:12px;color:var(--muted);">{{ $st }}</div>
            <div class="stat-num" data-stat="{{ $st }}">{{ $appointments->where('status', $st)->count() }}</div>
        </div>
    @endforeach
</div>

<div class="card" style="overflow-x:auto;">
    <table id="queueTable">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pasien</th>
                <th>Dokter &amp; Jadwal</th>
                <th>Status</th>
                <th>Pembayaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($appointments as $a)
                <tr data-status="{{ $a->status }}">
                    <td><strong>{{ $a->booking_code }}</strong><br><span style="color:var(--muted);">{{ isset($numbers[$a->id]) ? 'Antrean #' . $numbers[$a->id] : 'Tidak dalam antrean' }}</span></td>
                    <td>
                        {{ optional($a->patient)->full_name ?? '-' }}<br>
                        @if ($a->patient_id)
                            <button type="button" class="link-btn" onclick="openHistory({{ $a->patient_id }})">Riwayat</button>
                        @endif
                    </td>
                    <td>
                        {{ optional(optional($a->doctor)->user)->name ?? '-' }}<br>
                        <span style="color:var(--muted);">{{ \Carbon\Carbon::parse($a->appointment_date)->format('Y-m-d') }} · {{ substr((string) $a->slot_start_time, 0, 5) }}</span>
                    </td>
                    <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                    <td>
                        @if ($a->payment)
                            <span class="badge badge-{{ $a->payment->status }}">{{ $a->payment->status }}</span><br>
                            @if ($a->payment->status === 'pending')
                                <span style="color:var(--err-ink);font-size:12px;font-weight:700;">Pasien lapor bayar ({{ strtoupper($a->payment->payment_method) }}) — cek lalu verifikasi</span><br>
                            @endif
                            <span style="color:var(--muted);">Rp {{ number_format($a->payment->amount, 0, ',', '.') }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <div class="actions">
                            @if ($a->status === 'pending')
                                <form method="POST" action="{{ route('reception.confirm', $a) }}">@csrf<button class="btn-ok">Confirm</button></form>
                            @endif
                            @if (in_array($a->status, ['pending','confirmed'], true))
                                <form method="POST" action="{{ route('reception.checkin', $a) }}">@csrf<button class="btn-ok">Check-in</button></form>
                                <form method="POST" action="{{ route('reception.no_show', $a) }}">@csrf<button class="btn-warn">No-Show</button></form>
                            @endif
                            @if ($a->payment && in_array($a->payment->status, ['unpaid','pending','failed'], true) && !in_array($a->status, ['cancelled','no_show'], true))
                                <form method="POST" action="{{ route('reception.pay', $a) }}" style="display:flex;gap:4px;">
                                    @csrf
                                    <select name="payment_method" style="padding:5px 6px;border:1px solid var(--border);border-radius:8px;font-size:12px;">
                                        @foreach (['cash' => 'Cash', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'gateway' => 'Gateway'] as $m => $label)
                                            <option value="{{ $m }}" @selected($a->payment->payment_method === $m)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button>Tandai Paid</button>
                                </form>
                            @endif
                            @if ($a->payment && $a->payment->status === 'paid' && in_array($a->status, ['cancelled','no_show'], true))
                                <form method="POST" action="{{ route('reception.refund', $a) }}" onsubmit="return confirm('Tandai pembayaran ini sudah direfund ke pasien?')">@csrf<button class="btn-warn">Refund</button></form>
                            @endif
                            @if (!in_array($a->status, ['completed','cancelled','no_show','in_consultation'], true))
                                <form method="POST" action="{{ route('reception.cancel', $a) }}">@csrf<button class="btn-warn">Cancel</button></form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="modal-backdrop" id="historyModal" onclick="if(event.target===this)closeHistory()">
    <div class="card" style="max-width:640px;width:100%;max-height:82vh;overflow-y:auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;" id="historyTitle">Riwayat Pasien</h3>
            <button type="button" class="link-btn" onclick="closeHistory()">Tutup</button>
        </div>
        <div id="historyBody" style="font-size:13px;color:var(--muted);">Memuat...</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('statusFilter').addEventListener('change', (e) => {
    const val = e.target.value;
    document.querySelectorAll('#queueTable tbody tr').forEach(tr => {
        tr.style.display = (val === 'all' || tr.dataset.status === val) ? '' : 'none';
    });
});



function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

async function openHistory(patientId) {
    const modal = document.getElementById('historyModal');
    const body = document.getElementById('historyBody');
    const title = document.getElementById('historyTitle');
    body.textContent = 'Memuat riwayat...';
    modal.classList.add('open');

    const res = await fetch(`/api/patients/${patientId}/history`);
    const data = await res.json();
    title.textContent = `Riwayat — ${data.patient?.full_name ?? 'Pasien'}`;

    if (!data.history || data.history.length === 0) {
        body.textContent = 'Belum ada riwayat kunjungan.';
        return;
    }

    // Semua data dari server di-escape: catatan diagnosis diketik manual oleh dokter sehingga
    // tidak boleh disisipkan sebagai HTML mentah (mencegah stored XSS).
    body.innerHTML = data.history.map(item => `
        <div style="padding:10px 0;border-bottom:1px solid var(--border);color:var(--ink);">
            <strong>${escapeHtml(item.booking_code)}</strong> · ${escapeHtml(item.appointment_date)} · <span class="badge">${escapeHtml(item.status)}</span><br>
            <span>${escapeHtml(item.treatment ?? '-')} · ${escapeHtml(item.doctor ?? '-')} · Bayar: ${escapeHtml(item.payment_status ?? '-')}</span>
        </div>
    `).join('');
}

function closeHistory() {
    document.getElementById('historyModal').classList.remove('open');
}
</script>
@endpush