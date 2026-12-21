<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\MedicalAccessLog;
use App\Models\Patient;
use Illuminate\Http\Request;

/**
 * Satu pintu untuk semua akses staf ke data pasien (prinsip hak akses minimum):
 *
 *  - Dokter   : hanya pasien yang pernah/sedang ia tangani sendiri (check-in, konsultasi, atau selesai).
 *               Boleh melihat data medis (diagnosis, resep, kontrol).
 *  - Resepsionis: hanya data administratif (identitas dasar, jadwal, status, pembayaran).
 *               Tidak pernah menerima diagnosis / catatan resep.
 *
 * Setiap akses (termasuk yang ditolak) dicatat di tabel medical_access_logs.
 */
class PatientRecordAccess
{
    /** Status booking yang membuktikan dokter benar-benar menangani pasien. */
    public const TREATED_STATUSES = ['checked_in', 'in_consultation', 'completed'];

    /**
     * Periksa hak akses, catat audit, lalu kembalikan apakah data MEDIS boleh disertakan.
     * Memanggil abort(403) bila akses ditolak.
     */
    public static function resolve(Request $request, Patient $patient, string $action): bool
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403, 'Akses ditolak.');

        if ($user->role === 'doctor') {
            $doctor = $user->doctor;
            $treated = $doctor && Appointment::where('doctor_id', $doctor->id)
                ->where('patient_id', $patient->id)
                ->whereIn('status', self::TREATED_STATUSES)
                ->exists();

            if (!$treated) {
                self::log($request, $patient, $action, 'medical', false);
                abort(403, 'Anda hanya dapat melihat pasien yang pernah Anda tangani.');
            }

            self::log($request, $patient, $action, 'medical', true);

            return true;
        }

        if ($user->role === 'receptionist') {
            self::log($request, $patient, $action, 'administrative', true);

            return false;
        }

        abort(403, 'Peran Anda tidak diizinkan mengakses data pasien.');
    }

    private static function log(Request $request, Patient $patient, string $action, string $scope, bool $granted): void
    {
        MedicalAccessLog::create([
            'user_id' => $request->user()?->id,
            'patient_id' => $patient->id,
            'action' => $action,
            'scope' => $scope,
            'granted' => $granted,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
