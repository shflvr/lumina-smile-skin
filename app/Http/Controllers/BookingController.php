<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use App\Support\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    /** Halaman beranda + wizard booking. */
    public function create(Request $request)
    {
        $doctors = Doctor::with(['user', 'specialization'])->get();
        $treatments = Treatment::with('specialization')
            ->where('is_active', 1)
            ->get();

        // Pasien yang sudah login: isi data diri otomatis.
        $prefill = [
            'full_name' => '',
            'phone' => '',
            'locked' => false,
        ];

        $user = $request->user();

        if ($user && $user->role === 'patient') {
            $patient = $user->patient;

            $prefill = [
                'full_name' => $patient?->full_name ?? $user->name,
                'phone' => $patient?->phone ?? (string) $user->phone,
                'locked' => true,
            ];
        }

        return view('booking.create', [
            'doctors' => $doctors,
            'treatments' => $treatments,
            'prefill' => $prefill,
            'minDate' => now()->toDateString(),
            'defaultDate' => now()->addDay()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]{8,20}$/',
            ],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'treatment_id' => ['nullable', 'exists:treatments,id'],
            'appointment_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'slot_start_time' => ['required', 'date_format:H:i'],
            'chief_complaint' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'appointment_date.after_or_equal' =>
                'Tanggal kunjungan tidak boleh sebelum hari ini.',
        ]);

        // Pasien yang login selalu memakai data akunnya sendiri.
        $user = $request->user();

        $accountPatient = ($user && $user->role === 'patient')
            ? $user->patient
            : null;

        // Pasien login wajib memiliki data pasien yang terhubung ke akunnya.
        if ($user && $user->role === 'patient' && !$accountPatient) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Data pasien pada akun Anda belum tersedia. Silakan hubungi admin klinik.'
                );
        }

        $appointmentDate = Carbon::parse(
            $validated['appointment_date']
        )->toDateString();

        $slotStart = $validated['slot_start_time'] . ':00';

        $phone = Patient::normalizePhone($validated['phone']);

        $result = DB::transaction(function () use (
            $validated,
            $appointmentDate,
            $slotStart,
            $phone,
            $accountPatient,
            $user
        ) {
            $doctor = Doctor::findOrFail($validated['doctor_id']);

            $treatment = !empty($validated['treatment_id'])
                ? Treatment::findOrFail($validated['treatment_id'])
                : null;

            // Kunci baris dokter agar booking bersamaan diproses bergantian.
            Doctor::whereKey($doctor->id)
                ->lockForUpdate()
                ->first();

            if ($msg = SlotService::treatmentMismatch($treatment, $doctor)) {
                return $msg;
            }

            $duration = $treatment?->duration_minutes ?? 30;

            // Validasi jadwal, hari libur, jam lewat, dan bentrok slot.
            if ($msg = SlotService::validate(
                $doctor->id,
                $appointmentDate,
                substr($slotStart, 0, 5),
                $duration
            )) {
                return $msg;
            }

            $startTs = strtotime($slotStart);

            $slotEnd = date(
                'H:i:s',
                $startTs + ($duration * 60)
            );

            // Gunakan pasien dari akun login atau cari/buat pasien tamu.
            $patient = $accountPatient ?: Patient::firstOrCreate(
                ['phone' => $phone],
                [
                    'full_name' => $validated['full_name'],
                    'medical_record_no' =>
                        'RM-LSS-' . strtoupper(Str::random(6)),
                ]
            );

            // Nomor antrean per dokter per tanggal.
            $queueNumber = (int) Appointment::where(
                'doctor_id',
                $doctor->id
            )
                ->where('appointment_date', $appointmentDate)
                ->max('queue_number') + 1;

            $bookingCode = 'LSS-'
                . str_replace('-', '', $appointmentDate)
                . '-'
                . strtoupper(Str::random(4));

            $appt = Appointment::create([
                'booking_code' => $bookingCode,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'treatment_id' => $treatment?->id,
                'appointment_date' => $appointmentDate,
                'slot_start_time' => $slotStart,
                'slot_end_time' => $slotEnd,
                'queue_number' => $queueNumber,
                'room_label' => $doctor->default_room,
                'chief_complaint' =>
                    $validated['chief_complaint'] ?? null,
                'status' => 'pending',
                'locked_until' => now()->addMinutes(15),
            ]);

            $amount = $treatment?->base_price
                ?? $doctor->consultation_fee;

            Payment::create([
                'appointment_id' => $appt->id,
                'amount' => $amount,
                'payment_method' => 'cash',
                'status' => 'unpaid',
            ]);

            AppointmentLog::create([
                'appointment_id' => $appt->id,
                'actor_id' => $user?->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Booking dibuat, slot dikunci 15 menit',
            ]);

            return $appt;
        });

        if (is_string($result)) {
            return back()
                ->withInput()
                ->with('error', $result);
        }

        // Arahkan pasien ke halaman status antrean.
        return redirect()
            ->route('queue.status', $result->booking_code)
            ->with(
                'success',
                "Booking berhasil dibuat! Simpan kode booking Anda: {$result->booking_code}"
            );
    }
}
