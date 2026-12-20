<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\ConsultationNote;
use App\Models\Doctor;
use App\Models\Patient;
use App\Support\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientPortalController extends Controller
{
    private const MIN_HOURS_BEFORE = 2;

    private const ACTIVE = [
        'pending',
        'confirmed',
        'checked_in',
        'in_consultation',
    ];

    public function index(Request $request)
    {
        $patient = $this->patientOf($request);

        if (!$patient) {
            return $this->missingPatientResponse();
        }

        $today = now()->toDateString();

        $upcoming = Appointment::with([
            'doctor.user',
            'treatment',
            'payment',
        ])
            ->where('patient_id', $patient->id)
            ->whereIn('status', self::ACTIVE)
            ->where('appointment_date', '>=', $today)
            ->orderBy('appointment_date')
            ->orderBy('slot_start_time')
            ->get();

        $upcomingIds = $upcoming->pluck('id');

        $history = Appointment::with([
            'doctor.user',
            'treatment',
            'payment',
            'consultationNote',
        ])
            ->where('patient_id', $patient->id)
            ->whereNotIn('id', $upcomingIds)
            ->orderByDesc('appointment_date')
            ->orderByDesc('slot_start_time')
            ->limit(30)
            ->get();

        $followUps = ConsultationNote::with([
            'appointment.doctor.user',
        ])
            ->whereHas(
                'appointment',
                fn ($q) => $q->where('patient_id', $patient->id)
            )
            ->whereNotNull('follow_up_date')
            ->where('follow_up_date', '>=', $today)
            ->orderBy('follow_up_date')
            ->get();

        $canModify = $upcoming->mapWithKeys(
            fn ($a) => [$a->id => $this->canModify($a)]
        );

        return view('account.index', [
            'patient' => $patient,
            'upcoming' => $upcoming,
            'history' => $history,
            'followUps' => $followUps,
            'numbers' => \App\Support\QueueTracker::numberMap($upcoming),
            'canModify' => $canModify,
            'minHours' => self::MIN_HOURS_BEFORE,
        ]);
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        $patient = $this->patientOf($request);

        if (!$patient) {
            return $this->missingPatientResponse();
        }

        $this->authorizeOwnership($patient, $appointment);

        $paidWarning = false;

        $ok = DB::transaction(function () use (
            $appointment,
            $request,
            &$paidWarning
        ) {
            $fresh = Appointment::with('payment')
                ->lockForUpdate()
                ->find($appointment->id);

            if (!$fresh || !$this->canModify($fresh)) {
                return false;
            }

            $from = $fresh->status;
            $fresh->status = 'cancelled';
            $fresh->locked_until = null;
            $fresh->save();

            AppointmentLog::create([
                'appointment_id' => $fresh->id,
                'actor_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => 'cancelled',
                'note' => 'Dibatalkan oleh pasien melalui Akun Saya',
            ]);

            $paidWarning = $fresh->payment
                && $fresh->payment->status === 'paid';

            return true;
        });

        if (!$ok) {
            return back()->with(
                'error',
                'Booking ini tidak dapat dibatalkan lagi. Silakan hubungi klinik.'
            );
        }

        $msg = "Booking {$appointment->booking_code} berhasil dibatalkan.";

        if ($paidWarning) {
            $msg .= ' Pembayaran sudah tercatat; hubungi resepsionis untuk proses pengembalian dana.';
        }

        return redirect()
            ->route('patient.home')
            ->with('success', $msg);
    }

    public function rescheduleForm(
        Request $request,
        Appointment $appointment
    ) {
        $patient = $this->patientOf($request);

        if (!$patient) {
            return $this->missingPatientResponse();
        }

        $this->authorizeOwnership($patient, $appointment);

        if (!$this->canModify($appointment)) {
            return redirect()
                ->route('patient.home')
                ->with(
                    'error',
                    'Booking ini tidak dapat dijadwalkan ulang. Silakan hubungi klinik.'
                );
        }

        $appointment->load([
            'doctor.user',
            'treatment',
        ]);

        return view('account.reschedule', [
            'appointment' => $appointment,
            'minDate' => now()->toDateString(),
        ]);
    }

    public function reschedule(
        Request $request,
        Appointment $appointment
    ) {
        $patient = $this->patientOf($request);

        if (!$patient) {
            return $this->missingPatientResponse();
        }

        $this->authorizeOwnership($patient, $appointment);

        $data = $request->validate([
            'appointment_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'slot_start_time' => [
                'required',
                'date_format:H:i',
            ],
        ]);

        $date = Carbon::parse(
            $data['appointment_date']
        )->toDateString();

        $time = $data['slot_start_time'];

        $result = DB::transaction(function () use (
            $appointment,
            $date,
            $time,
            $request
        ) {
            $fresh = Appointment::with('treatment')
                ->lockForUpdate()
                ->find($appointment->id);

            if (!$fresh || !$this->canModify($fresh)) {
                return 'locked';
            }

            $doctor = Doctor::whereKey($fresh->doctor_id)
                ->lockForUpdate()
                ->first();

            if (!$doctor) {
                return 'unavailable';
            }

            $duration = $fresh->treatment?->duration_minutes ?? 30;

            $newStart = Carbon::parse("{$date} {$time}");

            if ($newStart->lt(
                now()->addHours(self::MIN_HOURS_BEFORE)
            )) {
                return 'too_soon';
            }

            if (
                SlotService::validate(
                    $fresh->doctor_id,
                    $date,
                    $time,
                    $duration,
                    $fresh->id
                ) !== null
            ) {
                return 'unavailable';
            }

            $slotStart = $time . ':00';

            $old = Carbon::parse(
                $fresh->appointment_date->toDateString()
                . ' '
                . $fresh->slot_start_time
            )->format('d M Y H:i');

            $queueNumber = (int) Appointment::where(
                'doctor_id',
                $fresh->doctor_id
            )
                ->where('appointment_date', $date)
                ->max('queue_number') + 1;

            $fresh->appointment_date = $date;
            $fresh->slot_start_time = $slotStart;
            $fresh->slot_end_time = date(
                'H:i:s',
                strtotime($slotStart) + ($duration * 60)
            );

            $fresh->queue_number = $queueNumber;

            if ($fresh->status === 'pending') {
                $fresh->locked_until = now()->addMinutes(15);
            }

            $fresh->save();

            AppointmentLog::create([
                'appointment_id' => $fresh->id,
                'actor_id' => $request->user()->id,
                'from_status' => $fresh->status,
                'to_status' => $fresh->status,
                'note' => 'Dijadwalkan ulang oleh pasien: '
                    . $old
                    . ' -> '
                    . $newStart->format('d M Y H:i'),
            ]);

            return 'ok';
        });

        return match ($result) {
            'ok' => redirect()
                ->route('queue.status', $appointment->booking_code)
                ->with(
                    'success',
                    'Jadwal berhasil diubah. Berikut status antrean terbaru Anda.'
                ),

            'locked' => redirect()
                ->route('patient.home')
                ->with(
                    'error',
                    'Booking ini tidak dapat dijadwalkan ulang lagi. Silakan hubungi klinik.'
                ),

            'too_soon' => back()
                ->withInput()
                ->with(
                    'error',
                    'Jadwal baru minimal '
                    . self::MIN_HOURS_BEFORE
                    . ' jam dari sekarang.'
                ),

            default => back()
                ->withInput()
                ->with(
                    'error',
                    'Slot tersebut sudah terisi atau tidak tersedia. Pilih jam lain.'
                ),
        };
    }

    private function patientOf(Request $request): ?Patient
    {
        $user = $request->user();

        if (!$user) {
            return null;
        }

        return Patient::where('user_id', $user->id)->first();
    }

    private function missingPatientResponse()
    {
        abort(
            403,
            'Data pasien pada akun Anda belum tersedia. Silakan hubungi admin klinik.'
        );
    }

    private function authorizeOwnership(
        Patient $patient,
        Appointment $appointment
    ): void {
        abort_unless(
            (int) $appointment->patient_id === (int) $patient->id,
            403,
            'Booking ini bukan milik akun Anda.'
        );
    }

    private function canModify(Appointment $appointment): bool
    {
        if (!in_array(
            $appointment->status,
            ['pending', 'confirmed'],
            true
        )) {
            return false;
        }

        $start = Carbon::parse(
            $appointment->appointment_date->toDateString()
            . ' '
            . $appointment->slot_start_time
        );

        return $start->gte(
            now()->addHours(self::MIN_HOURS_BEFORE)
        );
    }
}
