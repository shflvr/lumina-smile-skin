<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\Carbon;

/**
 * Membangun "snapshot" status antrean satu booking: posisi, jumlah pasien di depan,
 * estimasi tunggu, siapa yang sedang dilayani, dan tahap progres.
 * Dipakai oleh halaman status (render awal) dan endpoint JSON (polling).
 */
class QueueTracker
{
    /** Status yang masuk hitungan antrean aktif (sama dengan halaman Waiting Time staf). */
    public const ACTIVE = ['confirmed', 'checked_in', 'in_consultation'];

    public const STEPS = [
        ['key' => 'pending', 'label' => 'Booking dibuat', 'hint' => 'Menunggu konfirmasi klinik'],
        ['key' => 'confirmed', 'label' => 'Dikonfirmasi', 'hint' => 'Jadwal Anda sudah dipastikan'],
        ['key' => 'checked_in', 'label' => 'Check-in', 'hint' => 'Sudah tiba & lapor ke resepsionis'],
        ['key' => 'in_consultation', 'label' => 'Sedang konsultasi', 'hint' => 'Giliran Anda berlangsung'],
        ['key' => 'completed', 'label' => 'Selesai', 'hint' => 'Kunjungan selesai'],
    ];

    public static function snapshot(Appointment $appt): array
    {
        $appt->loadMissing(['patient', 'doctor.user', 'treatment', 'payment']);

        $date = $appt->appointment_date->toDateString();
        $isToday = $appt->appointment_date->isToday();
        $time = substr((string) $appt->slot_start_time, 0, 5);

        $queue = Appointment::with('treatment')
            ->where('doctor_id', $appt->doctor_id)
            ->where('appointment_date', $date)
            ->whereIn('status', self::ACTIVE)
            ->orderBy('slot_start_time')
            ->orderBy('queue_number')
            ->get();

        $ahead = 0;
        $wait = 0;
        $position = null;
        foreach ($queue as $i => $q) {
            if ((int) $q->id === (int) $appt->id) {
                $position = $i + 1;
                break;
            }
            $ahead++;
            $wait += $q->treatment?->duration_minutes ?? 30;
        }

        $serving = $queue->firstWhere('status', 'in_consultation');
        // Nomor antrean = urutan booking aktif dokter pada hari itu, berdasarkan jam slot.
        $numbers = self::numberMap([$appt]);
        $status = $appt->status;
        $inQueue = $position !== null;
        $myTurn = $status === 'in_consultation';
        if ($myTurn) {
            $wait = 0;
        }

        $eta = ($inQueue && $isToday && !$myTurn) ? now()->addMinutes($wait)->format('H:i') : null;

        // Tahap progres (0..4); -1 untuk dibatalkan / tidak hadir.
        $stepIndex = collect(self::STEPS)->search(fn ($s) => $s['key'] === $status);
        $ended = in_array($status, ['cancelled', 'no_show'], true);

        [$headline, $sub] = self::copy($status, $appt, $ahead, $time, $isToday);

        $payment = $appt->payment;

        return [
            'booking_code' => $appt->booking_code,
            'status' => $status,
            'headline' => $headline,
            'sub' => $sub,
            'step' => $ended ? -1 : ($stepIndex === false ? 0 : $stepIndex),
            'ended' => $ended,
            'in_queue' => $inQueue,
            'position' => $position,
            'ahead' => $ahead,
            'wait_minutes' => $wait,
            'eta' => $eta,
            'my_turn' => $myTurn,
            'queue_number' => $numbers[$appt->id] ?? null,
            'serving_number' => $serving ? ($numbers[$serving->id] ?? null) : null,
            'is_today' => $isToday,
            'patient_name' => self::maskName($appt->patient?->full_name),
            'doctor' => $appt->doctor?->user?->name,
            'room' => $appt->room_label,
            'treatment' => $appt->treatment?->name ?? 'Konsultasi',
            'date_label' => Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y'),
            'time' => $time,
            'payment_status' => $payment?->status,
            'payment_amount' => $payment ? (int) $payment->amount : null,
            'locked_until' => ($status === 'pending' && $appt->locked_until && $appt->locked_until->isFuture())
                ? $appt->locked_until->format('H:i') : null,
            'updated_at' => now()->format('H:i:s'),
        ];
    }

    /**
     * Nomor antrean yang ditampilkan: urutan booking aktif (bukan batal / no-show / pending kedaluwarsa)
     * per dokter per hari, diurutkan menurut jam slot. Kolom queue_number di DB hanya urutan pembuatan
     * booking (tidak pernah dipakai ulang) sehingga tidak cocok ditampilkan sebagai nomor antrean.
     *
     * @param  iterable<Appointment>  $appointments
     * @return array<int, int>  id booking => nomor antrean
     */
    public static function numberMap(iterable $appointments): array
    {
        $appointments = collect($appointments);
        if ($appointments->isEmpty()) {
            return [];
        }

        $rows = Appointment::whereIn('doctor_id', $appointments->pluck('doctor_id')->unique()->all())
            ->whereIn('appointment_date', $appointments->map(fn ($a) => $a->appointment_date->toDateString())->unique()->all())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($q) {
                $q->where('status', '!=', 'pending')
                    ->orWhereNull('locked_until')
                    ->orWhere('locked_until', '>', now());
            })
            ->orderBy('slot_start_time')
            ->orderBy('queue_number')
            ->get(['id', 'doctor_id', 'appointment_date', 'slot_start_time', 'queue_number']);

        $map = [];
        $counter = [];
        foreach ($rows as $r) {
            $key = $r->doctor_id . '|' . $r->appointment_date->toDateString();
            $counter[$key] = ($counter[$key] ?? 0) + 1;
            $map[$r->id] = $counter[$key];
        }

        return $map;
    }

    /** "Alya Maharani" -> "Alya M." — halaman publik tidak menampilkan nama lengkap. */
    public static function maskName(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) {
            return 'Pasien';
        }

        return count($parts) === 1
            ? $parts[0]
            : $parts[0] . ' ' . mb_strtoupper(mb_substr($parts[1], 0, 1)) . '.';
    }

    private static function copy(string $status, Appointment $appt, int $ahead, string $time, bool $isToday): array
    {
        return match ($status) {
            'pending' => [
                'Menunggu konfirmasi klinik',
                ($appt->locked_until && $appt->locked_until->isFuture())
                    ? 'Slot Anda ditahan sampai ' . $appt->locked_until->format('H:i') . '. Resepsionis akan segera mengonfirmasi.'
                    : 'Resepsionis akan segera mengonfirmasi booking Anda.',
            ],
            'confirmed' => [
                'Booking terkonfirmasi',
                'Datang 10–15 menit sebelum jam ' . $time . ', lalu lakukan check-in di meja resepsionis.',
            ],
            'checked_in' => [
                'Anda sudah check-in',
                $ahead > 0
                    ? "Ada {$ahead} pasien di depan Anda. Mohon menunggu di ruang tunggu."
                    : 'Anda berikutnya. Mohon bersiap, dokter akan segera memanggil.',
            ],
            'in_consultation' => ['Giliran Anda sedang berlangsung', 'Silakan menuju ruang periksa.'],
            'completed' => ['Kunjungan selesai', 'Terima kasih sudah berkunjung ke Lumina. Cek catatan kontrol di Akun Saya.'],
            'cancelled' => ['Booking dibatalkan', 'Anda dapat membuat booking baru kapan saja.'],
            'no_show' => ['Ditandai tidak hadir', 'Silakan buat booking baru bila masih memerlukan layanan.'],
            default => ['Status booking', ''],
        };
    }
}
