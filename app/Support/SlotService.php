<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Treatment;
use Illuminate\Support\Facades\DB;

class SlotService
{
    /**
     * Query booking yang masih memegang slot.
     * Pending yang kuncinya sudah kedaluwarsa tidak dihitung.
     */
    public static function activeQuery(
        int|string $doctorId,
        string $date,
        int|string|null $excludeId = null
    ) {
        $q = Appointment::where('doctor_id', $doctorId)
            ->where('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($q) {
                $q->where('status', '!=', 'pending')
                    ->orWhereNull('locked_until')
                    ->orWhere('locked_until', '>', now());
            });

        if ($excludeId !== null) {
            $q->where('id', '!=', $excludeId);
        }

        return $q;
    }

    /**
     * Memeriksa apakah dua rentang waktu bertabrakan.
     * Format waktu: H:i:s.
     */
    public static function conflicts(
        int|string $doctorId,
        string $date,
        string $start,
        string $end,
        int|string|null $excludeId = null
    ): bool {
        return self::activeQuery($doctorId, $date, $excludeId)
            ->where('slot_start_time', '<', $end)
            ->where('slot_end_time', '>', $start)
            ->exists();
    }

    /**
     * Menghasilkan slot praktik dokter.
     *
     * @return array{slots: array<int, array{time: string, available: bool}>, reason?: string}
     */
    public static function forDoctor(
        int|string $doctorId,
        string $date,
        int|string|null $excludeAppointmentId = null,
        ?int $duration = null
    ): array {
        $dayOfWeek = date('w', strtotime($date));

        $exception = DB::table('schedule_exceptions')
            ->where('doctor_id', $doctorId)
            ->where('exception_date', $date)
            ->first();

        if ($exception && $exception->type === 'off') {
            return [
                'slots' => [],
                'reason' => $exception->reason ?: 'Dokter sedang libur.',
            ];
        }

        $schedule = DB::table('doctor_schedules')
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', 1)
            ->first();

        // Exception modified dapat menggantikan jadwal reguler.
        // Jika jam exception kosong, gunakan jam jadwal reguler.
        $startTime = $exception?->start_time ?: $schedule?->start_time;
        $endTime = $exception?->end_time ?: $schedule?->end_time;

        if (!$startTime || !$endTime) {
            return [
                'slots' => [],
                'reason' => 'Jadwal praktik dokter belum tersedia atau belum lengkap.',
            ];
        }

        $step = max((int) ($schedule?->slot_duration_minutes ?? 30), 1);
        $length = max($duration ?? $step, 1);

        $startTimestamp = strtotime((string) $startTime);
        $endTimestamp = strtotime((string) $endTime);

        if (
            $startTimestamp === false
            || $endTimestamp === false
            || $endTimestamp <= $startTimestamp
        ) {
            return [
                'slots' => [],
                'reason' => 'Rentang jam praktik dokter tidak valid.',
            ];
        }

        $booked = self::activeQuery(
            $doctorId,
            $date,
            $excludeAppointmentId
        )
            ->get(['slot_start_time', 'slot_end_time'])
            ->map(fn ($appointment) => [
                strtotime((string) $appointment->slot_start_time),
                strtotime((string) $appointment->slot_end_time),
            ])
            ->all();

        $slots = [];
        $current = $startTimestamp;
        $isToday = $date === now()->toDateString();
        $nowTimestamp = strtotime(now()->format('H:i'));

        while ($current + ($step * 60) <= $endTimestamp) {
            $slotEnd = $current + ($length * 60);

            $fits = $slotEnd <= $endTimestamp;
            $free = true;

            foreach ($booked as [$bookedStart, $bookedEnd]) {
                if (
                    $bookedStart !== false
                    && $bookedEnd !== false
                    && $bookedStart < $slotEnd
                    && $bookedEnd > $current
                ) {
                    $free = false;
                    break;
                }
            }

            $slots[] = [
                'time' => date('H:i', $current),
                'available' => $fits
                    && $free
                    && !($isToday && $current <= $nowTimestamp),
            ];

            $current += $step * 60;
        }

        return ['slots' => $slots];
    }

    /**
     * Validasi server-side sebuah slot.
     * Mengembalikan pesan error atau null jika valid.
     */
    public static function validate(
        int|string $doctorId,
        string $date,
        string $time,
        int $duration,
        int|string|null $excludeId = null
    ): ?string {
        $result = self::forDoctor(
            $doctorId,
            $date,
            $excludeId,
            $duration
        );

        if (empty($result['slots'])) {
            return $result['reason']
                ?? 'Dokter tidak praktik pada tanggal tersebut.';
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

    /**
     * Memeriksa kecocokan treatment dengan spesialisasi dokter.
     */
    public static function treatmentMismatch(
        ?Treatment $treatment,
        $doctor
    ): ?string {
        if (
            $treatment
            && (int) $treatment->specialization_id
                !== (int) $doctor->specialization_id
        ) {
            return 'Layanan yang dipilih tidak ditangani oleh dokter tersebut. Pilih dokter yang sesuai dengan layanan.';
        }

        return null;
    }
}
