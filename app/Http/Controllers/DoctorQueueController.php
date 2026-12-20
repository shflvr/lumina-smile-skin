<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\ConsultationNote;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DoctorQueueController extends Controller
{
    /** ID dokter yang sedang login; akun dokter tanpa profil dokter ditolak. */
    private function currentDoctorId(): int
    {
        $doctor = Auth::user()?->doctor;
        abort_unless($doctor, 403, 'Akun ini tidak terhubung ke profil dokter.');

        return (int) $doctor->id;
    }

    /** Dokter hanya boleh menangani pasien miliknya sendiri. */
    private function authorizeOwn(Appointment $appointment): void
    {
        abort_unless(
            (int) $appointment->doctor_id === $this->currentDoctorId(),
            403,
            'Pasien ini bukan pasien Anda.'
        );
    }

    /**
     * Default: pasien dokter ini hari ini, plus yang masih berjalan (checked_in / in_consultation) dari hari lain.
     * ?date=YYYY-MM-DD menampilkan satu hari tertentu.
     */
    public function index(Request $request)
    {
        $raw = (string) $request->query('date', '');
        $date = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) && strtotime($raw) !== false)
            ? Carbon::parse($raw)->toDateString()
            : now()->toDateString();

        $isToday = $date === now()->toDateString();

        $appointments = Appointment::with(['patient', 'doctor.user', 'treatment', 'consultationNote'])
            ->where('doctor_id', $this->currentDoctorId())
            ->whereIn('status', ['checked_in', 'in_consultation', 'completed'])
            ->where(function ($q) use ($date, $isToday) {
                $q->where('appointment_date', $date);
                if ($isToday) {
                    $q->orWhereIn('status', ['checked_in', 'in_consultation']);
                }
            })
            ->orderBy('appointment_date')
            ->orderBy('slot_start_time')
            ->orderBy('queue_number')
            ->get();

        return view('doctor.queue', compact('appointments', 'date'));
    }

    public function start(Appointment $appointment)
    {
        $this->authorizeOwn($appointment);

        if ($appointment->status !== 'checked_in') {
            return back()->with('error', 'Hanya pasien berstatus checked_in yang bisa mulai konsultasi.');
        }

        if ($appointment->appointment_date->isFuture()) {
            return back()->with('error', 'Jadwal pasien ini belum tiba, konsultasi belum bisa dimulai.');
        }

        // Satu dokter melayani satu pasien pada satu waktu.
        $busy = Appointment::where('doctor_id', $appointment->doctor_id)
            ->where('status', 'in_consultation')
            ->where('id', '!=', $appointment->id)
            ->exists();
        if ($busy) {
            return back()->with('error', 'Selesaikan konsultasi yang sedang berjalan sebelum memulai pasien berikutnya.');
        }

        DB::transaction(function () use ($appointment) {
            $appointment->update(['status' => 'in_consultation']);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => 'checked_in',
                'to_status' => 'in_consultation',
                'note' => 'Dokter memulai konsultasi',
            ]);
        });

        return back()->with('success', "Konsultasi {$appointment->booking_code} dimulai.");
    }

    public function complete(Request $request, Appointment $appointment)
    {
        $this->authorizeOwn($appointment);

        if ($appointment->status !== 'in_consultation') {
            return back()->with('error', 'Mulai konsultasi dulu sebelum menyelesaikannya.');
        }

        $validated = $request->validate([
            'diagnosis' => ['required', 'string', 'max:500'],
            'prescription' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($appointment, $validated) {
            $from = $appointment->status;

            $combinedPrescription = collect([
                $validated['prescription'] ?? null,
                $validated['notes'] ?? null,
            ])->filter()->implode(' | ');

            ConsultationNote::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'doctor_id' => $appointment->doctor_id,
                    'diagnosis_summary' => $validated['diagnosis'],
                    'prescription_note' => $combinedPrescription !== '' ? $combinedPrescription : null,
                    'follow_up_date' => $validated['follow_up_date'] ?? null,
                ]
            );

            $appointment->update(['status' => 'completed']);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'actor_id' => Auth::id(),
                'from_status' => $from,
                'to_status' => 'completed',
                'note' => 'Konsultasi selesai dan catatan disimpan',
            ]);
        });

        return back()->with('success', "Konsultasi {$appointment->booking_code} selesai.");
    }
}