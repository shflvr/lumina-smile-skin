<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Treatment;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung slot jam praktik dokter dan memvalidasi sebuah slot di sisi server.
 * Dipakai bersama oleh API slot, booking, reschedule pasien, dan konfirmasi resepsionis.
 *
 * Ketersediaan dihitung berdasarkan RENTANG waktu (mulai–selesai), bukan hanya jam mulai,
 * sehingga treatment yang lebih panjang dari slot tidak bisa menabrak booking lain.
 */
class SlotService
{
    /** Query booking yang masih "memegang" slot (pending yang kuncinya habis tidak dihitung). */
    private static function activeQuery(int|string $doctorId, string $date, int|string|null $excludeId = null)
    {
        $q = Appointment::where('doctor_id', $doctorId)
            ->where('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($q) {
                $q->where('status', '!=', 'pending')
                    ->orWhereNull('locked_until')
                    ->orWhere('locked_until', '>', now());
            });

        if ($excludeId) {
            $q->where('id', '!=', $excludeId);
        }

        return $q;
    }

    /**
     * Apakah rentang [$start, $end) bertabrakan dengan booking aktif lain?
     * $start / $end berformat H:i:s.
     */
    public static function conflicts(int|string $doctorId, string $date, string $start, string $end, int|string|null $excludeId = null): bool
    {
        return self::activeQuery($doctorId, $date, $excludeId)
            ->where('slot_start_time', '<', $end)
            ->where('slot_end_time', '>', $start)
            ->exists();
    }

    /**
     * @param  int|null  $duration  lama treatment (menit); bila null dipakai durasi slot jadwal.
     * @return array{slots: array<int, array{time: string, available: bool}>, reason?: string}
     */
    public static function forDoctor(int|string $doctorId, string $date, int|string|null $excludeAppointmentId = null, ?int $duration = null): array
    {
        $dayOfWeek = date('w', strtotime($date));

        $exception = DB::table('schedule_exceptions')
            ->where('doctor_id', $doctorId)
            ->where('exception_date', $date)
            ->first();

        if ($exception && $exception->type === 'off') {
            return ['slots' => [], 'reason' => $exception->reason ?? 'Dokter sedang libur'];
        }

        $schedule = DB::table('doctor_schedules')
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', 1)
            ->first();

        if (!$schedule && !$exception) {
            return ['slots' => [], 'reason' => 'Tidak ada jadwal praktik pada hari ini'];
        }

        $startTime = $exception->start_time ?? $schedule->start_time;
        $endTime = $exception->end_time ?? $schedule->end_time;
        $step = (int) ($schedule->slot_duration_minutes ?? 30);
        $length = max($duration ?? $step, 1);

        $booked = self::activeQuery($doctorId, $date, $excludeAppointmentId)
            ->get(['slot_start_time', 'slot_end_time'])
            ->map(fn ($a) => [strtotime((string) $a->slot_start_time), strtotime((string) $a->slot_end_time)])
            ->all();

        $slots = [];
        $current = strtotime($startTime);
        $end = strtotime($endTime);
        $isToday = $date === now()->toDateString();
        $nowTs = strtotime(now()->format('H:i'));

        while ($current + ($step * 60) <= $end) {
            $slotEnd = $current + ($length * 60);

            $fits = $slotEnd <= $end;
            $free = true;
            foreach ($booked as [$bs, $be]) {
                if ($bs < $slotEnd && $be > $current) {
                    $free = false;
                    break;
                }
            }

            $slots[] = [
                'time' => date('H:i', $current),
                // tidak muat di jam praktik / bertabrakan / jam sudah lewat hari ini => tidak tersedia
                'available' => $fits && $free && !($isToday && $current <= $nowTs),
            ];
            $current += $step * 60;
        }

        return ['slots' => $slots];
    }

    /**
     * Validasi server-side sebuah slot. Mengembalikan pesan error, atau null bila slot valid.
     *
     * @param  string  $time  format H:i
     */
    public static function validate(int|string $doctorId, string $date, string $time, int $duration, int|string|null $excludeId = null): ?string
    {
        $result = self::forDoctor($doctorId, $date, $excludeId, $duration);

        if (empty($result['slots'])) {
            return $result['reason'] ?? 'Dokter tidak praktik pada tanggal tersebut.';
        }

        $match = collect($result['slots'])->firstWhere('time', $time);
        if (!$match) {
            return 'Jam tersebut di luar jadwal praktik dokter.';
        }
        if (!$match['available']) {
            return 'Jam tersebut sudah terisi, tidak muat untuk durasi layanan, atau sudah lewat. Pilih jam lain.';
        }

        return null;
    }

    /** Pesan error bila treatment tidak sesuai spesialisasi dokter; null bila cocok / tanpa treatment. */
    public static function treatmentMismatch(?Treatment $treatment, $doctor): ?string
    {
        if ($treatment && (int) $treatment->specialization_id !== (int) $doctor->specialization_id) {
            return 'Layanan yang dipilih tidak ditangani oleh dokter tersebut. Pilih dokter yang sesuai dengan layanan.';
        }

        return null;
    }
}
