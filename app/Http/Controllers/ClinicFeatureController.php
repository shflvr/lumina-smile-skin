<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Treatment;
use App\Support\PatientRecordAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicFeatureController extends Controller
{
    /** Ambil parameter tanggal YYYY-MM-DD yang valid; bila kosong / rusak kembali ke $default (atau hari ini). */
    private function dateParam(Request $request, string $key, ?string $default = null): string
    {
        $raw = (string) $request->query($key, '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            [$y, $m, $d] = array_map('intval', explode('-', $raw));
            if (checkdate($m, $d, $y)) {
                return $raw;
            }
        }

        return $default ?? now()->toDateString();
    }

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
        $date = $this->dateParam($request, 'date');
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

    // 3. Patient Profile & Riwayat (isi mengikuti peran: dokter = medis, resepsionis = administratif)
    public function patientProfile(Request $request, Patient $patient)
    {
        $withMedical = PatientRecordAccess::resolve($request, $patient, 'view_profile');

        $appointments = Appointment::with(
            $withMedical
                ? ['doctor.user', 'treatment', 'consultationNote']
                : ['doctor.user', 'treatment', 'payment']
        )
            ->where('patient_id', $patient->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('slot_start_time')
            ->get();

        // Total transaksi hanya relevan untuk resepsionis; dokter tidak perlu data keuangan.
        $totalSpent = $withMedical
            ? null
            : $appointments->filter(fn($a) => $a->payment?->status === 'paid')
                ->sum(fn($a) => (float) $a->payment->amount);

        return view('features.patient-profile', compact('patient', 'appointments', 'totalSpent', 'withMedical'));
    }

    // 4. Dashboard Statistik (semua angka harian mengikuti tanggal yang dipilih)
    public function dashboard(Request $request)
    {
        $date = $this->dateParam($request, 'date');

        $totalPatients = Patient::count();
        $totalDoctors = Doctor::count();
        $totalTreatments = Treatment::where('is_active', true)->count();

        $todayBookings = Appointment::where('appointment_date', $date)->count();
        $statusCounts = Appointment::selectRaw('status, COUNT(*) as total')
            ->where('appointment_date', $date)
            ->groupBy('status')
            ->pluck('total', 'status');

        // Pendapatan = pembayaran yang LUNAS pada tanggal tsb (berdasarkan waktu bayar).
        $paidRevenue = Payment::where('status', 'paid')
            ->whereBetween('paid_at', [$date . ' 00:00:00', $date . ' 23:59:59'])
            ->sum('amount');

        // Belum dibayar = tagihan booking tanggal tsb yang masih aktif (batal / no-show tidak ditagih).
        $unpaidTotal = Payment::whereIn('status', ['unpaid', 'pending'])
            ->whereHas('appointment', fn ($q) => $q
                ->where('appointment_date', $date)
                ->whereNotIn('status', ['cancelled', 'no_show']))
            ->sum('amount');

        $unitBreakdown = DB::table('appointments')
            ->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->join('specializations', 'specializations.id', '=', 'doctors.specialization_id')
            ->where('appointments.appointment_date', $date)
            ->whereNotIn('appointments.status', ['cancelled', 'no_show'])
            ->selectRaw('specializations.unit as unit, COUNT(*) as total')
            ->groupBy('specializations.unit')
            ->pluck('total', 'unit');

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
        $from = $this->dateParam($request, 'from', now()->startOfMonth()->toDateString());
        $to = $this->dateParam($request, 'to');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $start = $from . ' 00:00:00';
        $end = $to . ' 23:59:59';

        // Lunas / refund dihitung menurut WAKTU BAYAR; tagihan belum lunas menurut tanggal kunjungan
        // dan hanya untuk booking yang masih aktif (batal / no-show tidak ditagih).
        $payments = Payment::with(['appointment.patient', 'appointment.treatment', 'appointment.doctor.user'])
            ->where(function ($q) use ($start, $end, $from, $to) {
                $q->whereIn('status', ['paid', 'refunded'])
                    ->whereBetween('paid_at', [$start, $end]);
            })
            ->orWhere(function ($q) use ($from, $to) {
                $q->whereIn('status', ['unpaid', 'pending'])
                    ->whereHas('appointment', fn ($a) => $a
                        ->whereBetween('appointment_date', [$from, $to])
                        ->whereNotIn('status', ['cancelled', 'no_show']));
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $totalPaid = $payments->where('status', 'paid')->sum('amount');
        $totalUnpaid = $payments->whereIn('status', ['unpaid', 'pending'])->sum('amount');
        $totalRefunded = $payments->where('status', 'refunded')->sum('amount');
        $byMethod = $payments->where('status', 'paid')
            ->groupBy('payment_method')
            ->map(fn ($group) => $group->sum('amount'));

        return view('features.revenue-report', compact('payments', 'from', 'to', 'totalPaid', 'totalUnpaid', 'totalRefunded', 'byMethod'));
    }

    // 6. Estimasi Waiting Time
    public function waitingTime(Request $request)
    {
        $date = $this->dateParam($request, 'date');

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