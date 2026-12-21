<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Membatalkan booking "pending" yang kunci slotnya (locked_until) sudah lewat.
 *
 * Tanpa ini booking pending menumpuk selamanya di antrean resepsionis dan terhitung
 * sebagai tagihan "belum dibayar". Booking yang pembayarannya sudah lunas atau sedang
 * menunggu verifikasi TIDAK dibatalkan otomatis agar uang pasien tidak "tersangkut".
 */
class ExpirePendingAppointments extends Command
{
    protected $signature = 'appointments:expire-pending';

    protected $description = 'Batalkan booking pending yang kunci slotnya sudah kedaluwarsa';

    public function handle(): int
    {
        $expired = 0;

        $ids = Appointment::where('status', 'pending')
            ->whereNotNull('locked_until')
            ->where('locked_until', '<', now())
            ->whereDoesntHave('payment', fn ($q) => $q->whereIn('status', ['paid', 'pending']))
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$expired) {
                // Ambil ulang & kunci baris: status bisa berubah (dikonfirmasi / dibayar) sejak query di atas.
                $appt = Appointment::with('payment')->whereKey($id)->lockForUpdate()->first();

                if (
                    !$appt
                    || $appt->status !== 'pending'
                    || !$appt->locked_until
                    || $appt->locked_until->isFuture()
                    || in_array($appt->payment?->status, ['paid', 'pending'], true)
                ) {
                    return;
                }

                $appt->update(['status' => 'cancelled', 'locked_until' => null]);

                AppointmentLog::create([
                    'appointment_id' => $appt->id,
                    'actor_id' => null,
                    'from_status' => 'pending',
                    'to_status' => 'cancelled',
                    'note' => 'Dibatalkan otomatis: kunci slot kedaluwarsa sebelum dikonfirmasi',
                ]);

                $expired++;
            });
        }

        $this->info("{$expired} booking pending kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
