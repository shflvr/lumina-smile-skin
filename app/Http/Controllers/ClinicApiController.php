<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Treatment;
use App\Support\PatientRecordAccess;
use App\Support\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicApiController extends Controller
{
    public function availableSlots(Request $request)
    {
        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'date' => ['required', 'date'],
            'treatment_id' => ['nullable', 'integer', 'exists:treatments,id'],
            'exclude_appointment_id' => ['nullable', 'integer'],
        ]);

        // Booking milik pasien yang login boleh diabaikan (dipakai saat reschedule).
        $exclude = null;
        $user = $request->user();
        if ($user && $user->role === 'patient' && !empty($validated['exclude_appointment_id'])) {
            $exclude = Appointment::where('id', $validated['exclude_appointment_id'])
                ->whereHas('patient', fn ($q) => $q->where('user_id', $user->id))
                ->value('id');
        }

        $duration = !empty($validated['treatment_id'])
            ? Treatment::find($validated['treatment_id'])?->duration_minutes
            : null;

        return response()->json(SlotService::forDoctor(
            $validated['doctor_id'],
            Carbon::parse($validated['date'])->toDateString(),
            $exclude,
            $duration
        ));
    }

    public function queueSummary()
    {
        $counts = Appointment::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json($counts);
    }

    /**
     * Riwayat kunjungan pasien. Isinya bergantung pada peran (lihat PatientRecordAccess):
     * resepsionis hanya menerima data administratif; dokter yang menangani pasien menerima catatan medis.
     * Data dikirim lewat array eksplisit (bukan dump model) supaya kolom baru tidak bocor otomatis.
     */
    public function patientHistory(Request $request, Patient $patient)
    {
        $withMedical = PatientRecordAccess::resolve($request, $patient, 'view_history');

        $appointments = Appointment::with(
            $withMedical
                ? ['doctor.user', 'treatment', 'consultationNote']
                : ['doctor.user', 'treatment', 'payment']
        )
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('slot_start_time')
            ->get();

        $patientData = [
            'id' => $patient->id,
            'full_name' => $patient->full_name,
            'phone' => $patient->phone,
            'medical_record_no' => $patient->medical_record_no,
        ];

        if ($withMedical) {
            $patientData['gender'] = $patient->gender;
            $patientData['birth_date'] = $patient->birth_date?->toDateString();
        }

        return response()->json([
            'scope' => $withMedical ? 'medical' : 'administrative',
            'patient' => $patientData,
            'history' => $appointments->map(function ($a) use ($withMedical) {
                $row = [
                    'booking_code' => $a->booking_code,
                    'appointment_date' => $a->appointment_date->toDateString(),
                    'time' => substr((string) $a->slot_start_time, 0, 5),
                    'status' => $a->status,
                    'treatment' => $a->treatment?->name ?? 'Konsultasi',
                    'doctor' => $a->doctor?->user?->name,
                ];

                if ($withMedical) {
                    $note = $a->consultationNote;
                    $row['consultation_note'] = $note ? [
                        'diagnosis_summary' => $note->diagnosis_summary,
                        'prescription_note' => $note->prescription_note,
                        'follow_up_date' => $note->follow_up_date?->toDateString(),
                    ] : null;
                } else {
                    $row['payment_status'] = $a->payment?->status;
                }

                return $row;
            })->values(),
        ])->header('Cache-Control', 'no-store');
    }
}
