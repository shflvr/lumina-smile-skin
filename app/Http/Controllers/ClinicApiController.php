<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Treatment;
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

    public function patientHistory(Patient $patient)
    {
        $history = Appointment::with(['doctor.user', 'treatment', 'consultationNote', 'payment'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->get();

        return response()->json([
            'patient' => $patient,
            'history' => $history,
        ]);
    }
}
