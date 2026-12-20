<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\QueueTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman status antrean publik berdasarkan kode booking (tanpa login).
 * Hanya menampilkan info antrean; tidak ada data medis dan nama pasien disamarkan.
 */
class QueueStatusController extends Controller
{
    public function lookup(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('code', '')));

        if ($code !== '') {
            $exists = Appointment::where('booking_code', $code)->exists();
            if ($exists) {
                return redirect()->route('queue.status', $code);
            }

            return redirect()->route('queue.lookup')->withInput()->with('error', 'Kode booking tidak ditemukan. Periksa kembali penulisannya.');
        }

        return view('queue.lookup');
    }

    public function show(string $code)
    {
        $appt = $this->find($code);
        $data = QueueTracker::snapshot($appt);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isOwner = $user !== null
            && $user->role === 'patient'
            && (int) $appt->patient?->user_id === (int) $user->id;

        return view('queue.status', [
            'data' => $data,
            'steps' => QueueTracker::STEPS,
            'isOwner' => $isOwner,
        ]);
    }

    public function data(string $code)
    {
        return response()->json(QueueTracker::snapshot($this->find($code)))
            ->header('Cache-Control', 'no-store');
    }

    private function find(string $code): Appointment
    {
        return Appointment::where('booking_code', strtoupper(trim($code)))->firstOrFail();
    }
}