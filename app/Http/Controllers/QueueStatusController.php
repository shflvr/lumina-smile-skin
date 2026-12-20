<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Support\QueueTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Halaman status antrean publik berdasarkan kode booking (tanpa login).
 * Hanya menampilkan info antrean; tidak ada data medis dan nama pasien disamarkan.
 */
class QueueStatusController extends Controller
{
    public function lookup(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('code', '')));

        if ($code !== '') {
            $exists = Appointment::where('booking_code', $code)->exists();
            if ($exists) {
                return redirect()->route('queue.status', $code);
            }

            return redirect()->route('queue.lookup')->withInput()->with('error', 'Kode booking tidak ditemukan. Periksa kembali penulisannya.');
        }

        return view('queue.lookup');
    }

    public function show(string $code)
    {
        $appt = $this->find($code);
        $data = QueueTracker::snapshot($appt);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isOwner = $user !== null
            && $user->role === 'patient'
            && (int) $appt->patient?->user_id === (int) $user->id;

        return view('queue.status', [
            'data' => $data,
            'steps' => QueueTracker::STEPS,
            'isOwner' => $isOwner,
            'qris' => $this->qris(),
        ]);
    }

    /**
     * Pasien melaporkan sudah membayar lewat QRIS. Status menjadi "pending" (menunggu verifikasi);
     * hanya resepsionis yang bisa menandainya lunas setelah mencocokkan mutasi / bukti bayar.
     */
    public function reportPayment(Request $request, string $code)
    {
        $appt = $this->find($code)->load('payment');
        $payment = $appt->payment;
        $back = redirect()->route('queue.status', $appt->booking_code);

        if (!$payment) {
            return $back->with('error', 'Data pembayaran belum tersedia. Silakan hubungi resepsionis.');
        }
        if (in_array($appt->status, ['cancelled', 'no_show'], true)) {
            return $back->with('error', 'Booking ini sudah dibatalkan / tidak hadir, pembayaran tidak dapat diproses.');
        }
        if ($payment->status === 'paid') {
            return $back->with('success', 'Pembayaran Anda sudah tercatat lunas.');
        }
        if ($payment->status === 'pending') {
            return $back->with('success', 'Pembayaran Anda sudah dilaporkan dan sedang menunggu verifikasi resepsionis.');
        }
        if ($payment->status === 'refunded') {
            return $back->with('error', 'Pembayaran ini sudah direfund. Silakan buat booking baru.');
        }

        DB::transaction(function () use ($appt, $payment) {
            $payment->update(['status' => 'pending', 'payment_method' => 'qris']);

            AppointmentLog::create([
                'appointment_id' => $appt->id,
                'actor_id' => Auth::id(),
                'from_status' => $appt->status,
                'to_status' => $appt->status,
                'note' => 'Pasien melaporkan sudah membayar via QRIS (menunggu verifikasi)',
            ]);
        });

        return $back->with('success', 'Terima kasih! Pembayaran Anda dilaporkan dan menunggu verifikasi resepsionis.');
    }

    /**
     * Gambar QRIS klinik: letakkan di public/images/qris.(png|jpg|jpeg|webp).
     * Saat APP_DEBUG=true dan gambar belum ada, tampil gambar CONTOH agar tampilannya bisa dicoba.
     * Di produksi tanpa gambar, kartu QRIS disembunyikan (tidak pernah menampilkan QR palsu).
     *
     * @return array{url: string, demo: bool}|null
     */
    private function qris(): ?array
    {
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            if (is_file(public_path("images/qris.$ext"))) {
                return ['url' => asset("images/qris.$ext"), 'demo' => false];
            }
        }

        if (config('app.debug') && is_file(public_path('images/qris-contoh.svg'))) {
            return ['url' => asset('images/qris-contoh.svg'), 'demo' => true];
        }

        return null;
    }

    public function data(string $code)
    {
        return response()->json(QueueTracker::snapshot($this->find($code)))
            ->header('Cache-Control', 'no-store');
    }

    private function find(string $code): Appointment
    {
        return Appointment::where('booking_code', strtoupper(trim($code)))->firstOrFail();
    }
}