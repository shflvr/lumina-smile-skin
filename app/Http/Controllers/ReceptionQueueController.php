<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Doctor;
use App\Support\SlotService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReceptionQueueController extends Controller
{
    public function index()
    {
        $appointments = Appointment::with(['patient', 'doctor.user', 'treatment', 'payment'])
            ->orderBy('appointment_date')
            ->orderBy('queue_number')
            ->get();

        return view('reception.queue', compact('appointments'));
    }

    /**
     * Booking pending yang kunci 15 menitnya sudah habis tidak lagi memegang slot.
     * Sebelum dikonfirmasi / check-in, pastikan slot-nya belum diambil booking lain.
     * Bila sudah diambil, booking dibatalkan otomatis dan pesan error dikembalikan.
     */
    private function releaseIfSlotTaken(Appointment $appointment): ?string
    {
        if ($appointment->status !== 'pending'
            || !$appointment->locked_until
            || $appointment->locked_until->isFuture()) {
            return null;
        }

        return DB::transaction(function () use ($appointment) {
            Doctor::whereKey($appointment->doctor_id)->lockForUpdate()->first();

            $taken = SlotService::conflicts(
                $appointment->doctor_id,
                $appointment->appointment_date->toDateString(),
                (string) $appointment->slot_start_time,
                (string) $appointment->slot_end_time,
                $appointment->id
            );

            if (!$taken) {
                return null;
            }

            $appointment->update(['status' => 'cancelled', 'locked_until' => null]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => 'pending',
                'to_status' => 'cancelled',
                'note' => 'Kunci slot kedaluwarsa dan slot sudah diambil booking lain',
            ]);

            return "Booking {$appointment->booking_code} sudah kedaluwarsa dan slotnya telah diambil booking lain, jadi dibatalkan. Minta pasien membuat booking baru.";
        });
    }

    public function confirm(Appointment $appointment)
    {
        if ($appointment->status !== 'pending') {
            return back()->with('error', 'Hanya booking berstatus pending yang bisa dikonfirmasi.');
        }

        if ($msg = $this->releaseIfSlotTaken($appointment)) {
            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($appointment) {
            $from = $appointment->status;
            $appointment->update([
                'status' => 'confirmed',
                'locked_until' => null,
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $from,
                'to_status' => 'confirmed',
                'note' => 'Dikonfirmasi oleh resepsionis',
            ]);
        });

        return back()->with('success', "Booking {$appointment->booking_code} berhasil dikonfirmasi.");
    }

    public function checkin(Appointment $appointment)
    {
        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', 'Status booking tidak valid untuk check-in.');
        }

        if ($msg = $this->releaseIfSlotTaken($appointment)) {
            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($appointment) {
            $from = $appointment->status;
            $appointment->update([
                'status' => 'checked_in',
                'locked_until' => null,
                'checked_in_by' => Auth::id(),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $from,
                'to_status' => 'checked_in',
                'note' => 'Pasien check-in, masuk antrean dokter',
            ]);
        });

        return back()->with('success', "Pasien {$appointment->booking_code} sudah check-in.");
    }

    public function pay(Appointment $appointment)
    {
        $payment = $appointment->payment;
        if (!$payment) {
            return back()->with('error', 'Data pembayaran belum tersedia.');
        }

        DB::transaction(function () use ($appointment, $payment) {
            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'verified_by' => Auth::id(),
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $appointment->status,
                'to_status' => $appointment->status,
                'note' => 'Pembayaran ditandai lunas (paid)',
            ]);
        });

        return back()->with('success', "Pembayaran {$appointment->booking_code} ditandai lunas.");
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

        return back()->with('success', "Booking {$appointment->booking_code} dibatalkan.");
    }

    public function noShow(Appointment $appointment)
    {
        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', 'Status tidak valid untuk ditandai no-show.');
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