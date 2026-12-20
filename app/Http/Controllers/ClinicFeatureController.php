<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ClinicFeatureController extends Controller
{
    // 1. Treatment Catalog
    public function treatments(Request $request)
    {
        $unit = $request->query('unit'); // 'dental' | 'skin' | null

        $treatments = Treatment::with('specialization')
            ->where('is_active', true)
            ->when($unit, fn($q) => $q->whereHas('specialization', fn($sq) => $sq->where('unit', $unit)))
            ->orderBy('specialization_id')
            ->orderBy('base_price')
            ->get();

        return view('features.treatments', compact('treatments', 'unit'));
    }

    // 2. Kalender Praktik Dokter
    public function doctorCalendar(Request $request)
    {
        $date = $request->query('date', now()->toDateString());
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;

        $doctors = Doctor::with([
            'user',
            'specialization',
            'schedules' => fn($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            'scheduleExceptions' => fn($q) => $q->where('exception_date', $date),
        ])->get();

        $appointmentsByDoctor = Appointment::with(['patient', 'treatment'])
            ->where('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('slot_start_time')
            ->get()
            ->groupBy('doctor_id');

        return view('features.doctor-calendar', compact('doctors', 'date', 'dayOfWeek', 'appointmentsByDoctor'));
    }

    // 3. Patient Profile & Riwayat Lengkap
    public function patientProfile(Patient $patient)
    {
        $appointments = Appointment::with(['doctor.user', 'treatment', 'payment', 'consultationNote'])
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('slot_start_time')
            ->get();

        $totalSpent = $appointments->filter(fn($a) => $a->payment?->status === 'paid')
            ->sum(fn($a) => (float) $a->payment->amount);

        return view('features.patient-profile', compact('patient', 'appointments', 'totalSpent'));
    }

    // 4. Dashboard Statistik
    public function dashboard(Request $request)
    {
        $date = $request->query('date', now()->toDateString());

        $totalPatients = Patient::count();
        $totalDoctors = Doctor::count();
        $totalTreatments = Treatment::where('is_active', true)->count();

        $todayBookings = Appointment::where('appointment_date', $date)->count();
        $statusCounts = Appointment::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $paidRevenue = Payment::where('status', 'paid')->sum('amount');
        $unpaidTotal = Payment::whereIn('status', ['unpaid', 'pending'])->sum('amount');

        $unitBreakdown = Appointment::with('doctor.specialization')
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get()
            ->groupBy(fn($a) => $a->doctor?->specialization?->unit ?? 'other')
            ->map->count();

        $recentAppointments = Appointment::with(['patient', 'doctor.user', 'treatment'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('features.dashboard', compact(
            'date',
            'totalPatients',
            'totalDoctors',
            'totalTreatments',
            'todayBookings',
            'statusCounts',
            'paidRevenue',
            'unpaidTotal',
            'unitBreakdown',
            'recentAppointments'
        ));
    }

    // 5. Laporan Pendapatan
    public function revenueReport(Request $request)
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $payments = Payment::with(['appointment.patient', 'appointment.treatment', 'appointment.doctor.user'])
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $totalPaid = $payments->where('status', 'paid')->sum('amount');
        $totalUnpaid = $payments->whereIn('status', ['unpaid', 'pending'])->sum('amount');
        $byMethod = $payments->where('status', 'paid')
            ->groupBy('payment_method')
            ->map(fn($group) => $group->sum('amount'));

        return view('features.revenue-report', compact('payments', 'from', 'to', 'totalPaid', 'totalUnpaid', 'byMethod'));
    }

    // 6. Estimasi Waiting Time
    public function waitingTime(Request $request)
    {
        $date = $request->query('date', now()->toDateString());

        $queue = Appointment::with(['patient', 'doctor.user', 'treatment'])
            ->where('appointment_date', $date)
            ->whereIn('status', ['confirmed', 'checked_in', 'in_consultation'])
            ->orderBy('doctor_id')
            ->orderBy('slot_start_time')
            ->orderBy('queue_number')
            ->get()
            ->groupBy('doctor_id');

        $estimates = [];
        foreach ($queue as $doctorId => $items) {
            $cumulativeMinutes = 0;
            foreach ($items as $appt) {
                $duration = $appt->treatment?->duration_minutes ?? 30;
                $estimates[$appt->id] = [
                    'wait_minutes' => $appt->status === 'in_consultation' ? 0 : $cumulativeMinutes,
                    'duration' => $duration,
                ];
                $cumulativeMinutes += $duration;
            }
        }

        return view('features.waiting-time', compact('queue', 'estimates', 'date'));
    }

    // 7. Notifikasi / Reminder Booking (WhatsApp & Text Siap Kirim)
    public function bookingReminder(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor.user', 'treatment', 'payment']);

        $phone = preg_replace('/[^0-9]/', '', (string) ($appointment->patient?->phone ?? ''));
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $dateStr = Carbon::parse($appointment->appointment_date)->format('d M Y');
        $timeStr = substr((string) $appointment->slot_start_time, 0, 5);
        $message = "Halo {$appointment->patient?->full_name}, pengingat jadwal kunjungan di Lumina Smile & Skin:\n"
            . "- Kode Booking: {$appointment->booking_code}\n"
            . "- Dokter: {$appointment->doctor?->user?->name}\n"
            . "- Layanan: " . ($appointment->treatment?->name ?? 'Konsultasi') . "\n"
            . "- Tanggal & Jam: {$dateStr} pukul {$timeStr} WIB\n"
            . "- Ruang: " . ($appointment->room_label ?? '-') . "\n"
            . "Mohon hadir 10 menit lebih awal. Terima kasih!";

        $waUrl = $phone ? "https://wa.me/{$phone}?text=" . urlencode($message) : null;

        return view('features.reminder', compact('appointment', 'message', 'waUrl'));
    }
}