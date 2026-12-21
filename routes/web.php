<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClinicApiController;
use App\Http\Controllers\ClinicFeatureController;
use App\Http\Controllers\DoctorQueueController;
use App\Http\Controllers\PatientAuthController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\QueueStatusController;
use App\Http\Controllers\ReceptionQueueController;
use Illuminate\Support\Facades\Route;

// Public Booking (beranda + wizard)
Route::get('/', [BookingController::class, 'create'])->name('booking.create');
Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('bookings.store');

// Publik (Katalog Layanan & Kalender Dokter)
Route::get('/treatments', [ClinicFeatureController::class, 'treatments'])->name('treatments.index');
Route::get('/doctors/calendar', [ClinicFeatureController::class, 'doctorCalendar'])->name('doctors.calendar');

// Publik: Status antrean live berdasarkan kode booking
Route::get('/antrean', [QueueStatusController::class, 'lookup'])->middleware('throttle:30,1')->name('queue.lookup');
Route::get('/antrean/{code}', [QueueStatusController::class, 'show'])->middleware('throttle:60,1')->name('queue.status');
Route::post('/antrean/{code}/bayar', [QueueStatusController::class, 'reportPayment'])->middleware('throttle:10,1')->name('queue.pay');
Route::get('/api/antrean/{code}', [QueueStatusController::class, 'data'])->middleware('throttle:60,1')->name('api.queue.status');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Pendaftaran akun pasien
Route::get('/daftar', [PatientAuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [PatientAuthController::class, 'register'])->middleware('throttle:6,1')->name('register.post');

// JSON Endpoints untuk Frontend
Route::get('/api/slots', [ClinicApiController::class, 'availableSlots'])->name('api.slots');
Route::get('/api/queue-summary', [ClinicApiController::class, 'queueSummary'])->name('api.queue.summary');
Route::get('/api/patients/{patient}/history', [ClinicApiController::class, 'patientHistory'])
    ->middleware(['auth', 'role:receptionist,doctor'])
    ->name('api.patient.history');

// Pasien (Akun Saya)
Route::middleware(['auth', 'role:patient'])
    ->prefix('akun')
    ->name('patient.')
    ->group(function () {
        Route::get('/', [PatientPortalController::class, 'index'])->name('home');
        Route::post('/appointments/{appointment}/cancel', [PatientPortalController::class, 'cancel'])->name('cancel');
        Route::get('/appointments/{appointment}/reschedule', [PatientPortalController::class, 'rescheduleForm'])->name('reschedule.form');
        Route::post('/appointments/{appointment}/reschedule', [PatientPortalController::class, 'reschedule'])->name('reschedule');
    });

// Staf (Resepsionis & Dokter) — pasien TIDAK boleh masuk. Isi data pasien dibatasi per peran di PatientRecordAccess.
Route::middleware(['auth', 'role:receptionist,doctor'])->group(function () {
    Route::get('/patients/{patient}', [ClinicFeatureController::class, 'patientProfile'])->name('patients.show');
    Route::get('/waiting-time', [ClinicFeatureController::class, 'waitingTime'])->name('waiting.time');
});

// Resepsionis
Route::middleware(['auth', 'role:receptionist'])
    ->prefix('reception')
    ->name('reception.')
    ->group(function () {
        Route::get('/queue', [ReceptionQueueController::class, 'index'])->name('queue');
        Route::post('/appointments/{appointment}/confirm', [ReceptionQueueController::class, 'confirm'])->name('confirm');
        Route::post('/appointments/{appointment}/checkin', [ReceptionQueueController::class, 'checkin'])->name('checkin');
        Route::post('/appointments/{appointment}/pay', [ReceptionQueueController::class, 'pay'])->name('pay');
        Route::post('/appointments/{appointment}/refund', [ReceptionQueueController::class, 'refund'])->name('refund');
        Route::post('/appointments/{appointment}/cancel', [ReceptionQueueController::class, 'cancel'])->name('cancel');
        Route::post('/appointments/{appointment}/no-show', [ReceptionQueueController::class, 'noShow'])->name('no_show');
    });

// Dashboard & Laporan (Khusus Resepsionis)
Route::middleware(['auth', 'role:receptionist'])->group(function () {
    // Reminder WA adalah tugas administratif: dokter tidak memerlukannya.
    Route::get('/appointments/{appointment}/reminder', [ClinicFeatureController::class, 'bookingReminder'])->name('appointments.reminder');

    Route::get('/dashboard', [ClinicFeatureController::class, 'dashboard'])->name('clinic.dashboard');
    Route::get('/reports/revenue', [ClinicFeatureController::class, 'revenueReport'])->name('reports.revenue');
});

// Dokter
Route::middleware(['auth', 'role:doctor'])
    ->prefix('doctor')
    ->name('doctor.')
    ->group(function () {
        Route::get('/queue', [DoctorQueueController::class, 'index'])->name('queue');
        Route::post('/appointments/{appointment}/start', [DoctorQueueController::class, 'start'])->name('start');
        Route::post('/appointments/{appointment}/complete', [DoctorQueueController::class, 'complete'])->name('complete');
    });