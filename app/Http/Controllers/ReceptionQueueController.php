<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Doctor;
use App\Support\QueueTracker;
use App\Support\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReceptionQueueController extends Controller
{
    /** Batas baris agar halaman tidak membengkak seiring waktu. */
    private const LIMIT = 300;

    private const OPEN_STATUSES = ['pending', 'confirmed', 'checked_in', 'in_consultation'];

    /**
     * Default: semua booking hari ini dan mendatang, ditambah booking lama yang belum selesai
     * (supaya tidak terlupakan). ?date=YYYY-MM-DD menampilkan satu hari, ?date=all menampilkan semua.
     */
    public function index(Request $request)
    {
        $raw = (string) $request->query('date', '');
        $mode = 'upcoming';
        $date = null;

        if ($raw === 'all') {
            $mode = 'all';
        } elseif ($raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) && strtotime($raw) !== false) {
            $mode = 'date';
            $date = Carbon::parse($raw)->toDateString();
        }

        $query = Appointment::with(['patient', 'doctor.user', 'treatment', 'payment'])
            ->orderBy('appointment_date')
            ->orderBy('slot_start_time')
            ->orderBy('queue_number');

        if ($mode === 'date') {
            $query->where('appointment_date', $date);
        } elseif ($mode === 'upcoming') {
            $query->where(function ($q) {
                $q->where('appointment_date', '>=', now()->toDateString())
                    ->orWhereIn('status', self::OPEN_STATUSES);
            });
        } else {
            $query->reorder()->orderByDesc('appointment_date')->orderByDesc('slot_start_time');
        }

        $appointments = $query->limit(self::LIMIT)->get();

        if ($mode === 'all') {
            $appointments = $appointments
                ->sortBy([['appointment_date', 'asc'], ['slot_start_time', 'asc']])
                ->values();
        }

        return view('reception.queue', [
            'appointments' => $appointments,
            'numbers' => QueueTracker::numberMap($appointments),
            'mode' => $mode,
            'date' => $date,
            'limit' => self::LIMIT,
        ]);
    }

    /**
     * Mengubah status booking dengan pemeriksaan slot dalam satu transaksi.
     */
    private function transitionStatus(
        Appointment $appointment,
        array $allowedStatuses,
        string $targetStatus,
        string $note,
        bool $checkVisitDate = false
    ): ?string {
        $actorId = Auth::id();

        return DB::transaction(function () use (
            $appointment,
            $allowedStatuses,
            $targetStatus,
            $note,
            $checkVisitDate,
            $actorId
        ) {
            // Ambil ulang appointment terbaru dan kunci barisnya.
            $fresh = Appointment::whereKey($appointment->id)
                ->lockForUpdate()
                ->first();

            if (!$fresh || !in_array($fresh->status, $allowedStatuses, true)) {
                return 'Status booking sudah berubah. Muat ulang halaman.';
            }

            // Check-in hanya pada hari kunjungan.
            if ($checkVisitDate && !$fresh->appointment_date->isToday()) {
                return 'Check-in hanya bisa dilakukan pada hari kunjungan ('
                    . $fresh->appointment_date->format('d M Y') . ').';
            }

            // Kunci dokter agar proses booking lain untuk dokter ini menunggu.
            Doctor::whereKey($fresh->doctor_id)->lockForUpdate()->first();

            // Booking pending yang kuncinya sudah kedaluwarsa perlu dicek ulang.
            if (
                $fresh->status === 'pending'
                && $fresh->locked_until
                && $fresh->locked_until->isPast()
            ) {
                $taken = SlotService::conflicts(
                    $fresh->doctor_id,
                    $fresh->appointment_date->toDateString(),
                    (string) $fresh->slot_start_time,
                    (string) $fresh->slot_end_time,
                    $fresh->id
                );

                if ($taken) {
                    $fresh->update([
                        'status' => 'cancelled',
                        'locked_until' => null,
                    ]);

                    AppointmentLog::create([
                        'appointment_id' => $fresh->id,
                        'actor_id' => $actorId,
                        'from_status' => 'pending',
                        'to_status' => 'cancelled',
                        'note' => 'Kunci slot kedaluwarsa dan slot sudah diambil booking lain',
                    ]);

                    return "Booking {$fresh->booking_code} sudah kedaluwarsa dan slotnya telah diambil booking lain, jadi dibatalkan. Minta pasien membuat booking baru.";
                }
            }

            $from = $fresh->status;

            $updates = [
                'status' => $targetStatus,
                'locked_until' => null,
            ];

            if ($targetStatus === 'checked_in') {
                $updates['checked_in_by'] = $actorId;
            }

            $fresh->update($updates);

            AppointmentLog::create([
                'appointment_id' => $fresh->id,
                'actor_id' => $actorId,
                'from_status' => $from,
                'to_status' => $targetStatus,
                'note' => $note,
            ]);

            return null;
        });
    }

    public function confirm(Appointment $appointment)
    {
        $error = $this->transitionStatus(
            $appointment,
            ['pending'],
            'confirmed',
            'Dikonfirmasi oleh resepsionis'
        );

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with(
            'success',
            "Booking {$appointment->booking_code} berhasil dikonfirmasi."
        );
    }

    public function checkin(Appointment $appointment)
    {
        $error = $this->transitionStatus(
            $appointment,
            ['pending', 'confirmed'],
            'checked_in',
            'Pasien check-in, masuk antrean dokter',
            true
        );

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with(
            'success',
            "Pasien {$appointment->booking_code} sudah check-in."
        );
    }

    public function pay(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,transfer,gateway,qris'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $payment = $appointment->payment;

        if (!$payment) {
            return back()->with('error', 'Data pembayaran belum tersedia.');
        }

        if (in_array($appointment->status, ['cancelled', 'no_show'], true)) {
            return back()->with('error', 'Booking yang dibatalkan / tidak hadir tidak bisa ditandai lunas.');
        }

        if ($payment->status === 'paid') {
            return back()->with('error', 'Pembayaran ini sudah tercatat lunas.');
        }

        if ($payment->status === 'refunded') {
            return back()->with('error', 'Pembayaran ini sudah direfund. Buat booking baru bila pasien ingin kembali.');
        }

        DB::transaction(function () use ($appointment, $payment, $data) {
            $payment->update([
                'status' => 'paid',
                'payment_method' => $data['payment_method'],
                'paid_at' => now(),
                'verified_by' => Auth::id(),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $appointment->status,
                'to_status' => $appointment->status,
                'note' => 'Pembayaran ditandai lunas (paid) via ' . $data['payment_method'],
            ]);
        });

        return back()->with('success', "Pembayaran {$appointment->booking_code} ditandai lunas.");
    }

    /** Tandai pembayaran yang sudah lunas sebagai direfund setelah booking dibatalkan / no-show. */
    public function refund(Appointment $appointment)
    {
        $payment = $appointment->payment;

        if (!$payment || $payment->status !== 'paid') {
            return back()->with('error', 'Tidak ada pembayaran lunas yang bisa direfund.');
        }

        if (!in_array($appointment->status, ['cancelled', 'no_show'], true)) {
            return back()->with('error', 'Refund hanya untuk booking yang dibatalkan atau tidak hadir.');
        }

        DB::transaction(function () use ($appointment, $payment) {
            $payment->update(['status' => 'refunded']);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $appointment->status,
                'to_status' => $appointment->status,
                'note' => 'Pembayaran ditandai refunded (dana dikembalikan ke pasien)',
            ]);
        });

        return back()->with('success', "Pembayaran {$appointment->booking_code} ditandai refunded.");
    }

    public function cancel(Appointment $appointment)
    {
        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'Booking ini tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($appointment) {
            $from = $appointment->status;

            $appointment->update([
                'status' => 'cancelled',
                'locked_until' => null,
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $from,
                'to_status' => 'cancelled',
                'note' => 'Booking dibatalkan oleh resepsionis',
            ]);
        });

        $msg = "Booking {$appointment->booking_code} dibatalkan.";

        if ($appointment->payment?->status === 'paid') {
            $msg .= ' Pembayaran sudah lunas: gunakan tombol "Refund" setelah dana dikembalikan.';
        }

        return back()->with('success', $msg);
    }

    public function noShow(Appointment $appointment)
    {
        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', 'Status tidak valid untuk ditandai no-show.');
        }

        if ($appointment->appointment_date->isFuture()) {
            return back()->with('error', 'Belum bisa ditandai no-show: jadwal kunjungan masih di masa depan.');
        }

        DB::transaction(function () use ($appointment) {
            $from = $appointment->status;

            $appointment->update([
                'status' => 'no_show',
                'locked_until' => null,
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $from,
                'to_status' => 'no_show',
                'note' => 'Pasien tidak hadir (no-show)',
            ]);
        });

        return back()->with('success', "Pasien {$appointment->booking_code} ditandai no-show.");
    }
}
