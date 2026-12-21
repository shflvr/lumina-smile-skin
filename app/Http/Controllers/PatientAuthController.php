<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientAuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Pendaftaran akun pasien.
     *
     * Keamanan: jika nomor HP sudah punya riwayat di klinik (dibuat lewat booking tamu),
     * akun baru hanya boleh "mengklaim" riwayat itu bila pendaftar menyebutkan salah satu
     * kode booking milik nomor tersebut. Tanpa ini, siapa pun yang tahu nomor HP orang lain
     * bisa membaca riwayat medisnya.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female'],
            'claim_code' => ['nullable', 'string', 'max:40'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $phone = Patient::normalizePhone($data['phone']);

        // Cari pasien lama dengan nomor ini (format nomor di data lama bisa beragam).
        $rest = ltrim($phone, '0');
        $variants = array_values(array_unique([$phone, $rest, '62' . $rest, '+62' . $rest]));
        $existing = Patient::whereIn('phone', $variants)->orderBy('id')->first();

        if ($existing && $existing->user_id) {
            throw ValidationException::withMessages([
                'phone' => 'Nomor ini sudah terhubung ke sebuah akun. Silakan masuk, atau hubungi klinik bila merasa ini keliru.',
            ]);
        }

        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'Nomor ini sudah dipakai akun lain.',
            ]);
        }

        if ($existing && Appointment::where('patient_id', $existing->id)->exists()) {
            $code = strtoupper(trim((string) ($data['claim_code'] ?? '')));
            $owns = $code !== '' && Appointment::where('patient_id', $existing->id)
                ->whereRaw('UPPER(booking_code) = ?', [$code])
                ->exists();

            if (!$owns) {
                throw ValidationException::withMessages([
                    'claim_code' => 'Nomor ini sudah punya riwayat di klinik. Untuk menghubungkannya, masukkan salah satu kode booking lama (contoh: LSS-20261221-K7M2QX9P).',
                ]);
            }
        }

        $user = DB::transaction(function () use ($data, $phone, $existing) {
            $user = User::create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $phone,
                'password_hash' => Hash::make($data['password']),
                'role' => 'patient',
                'is_active' => 1,
            ]);

            if ($existing) {
                // Hubungkan akun ke riwayat lama; lengkapi data yang masih kosong.
                $existing->user_id = $user->id;
                $existing->birth_date ??= $data['birth_date'] ?? null;
                $existing->gender ??= $data['gender'] ?? null;
                $existing->save();
            } else {
                Patient::create([
                    'user_id' => $user->id,
                    'full_name' => $data['full_name'],
                    'birth_date' => $data['birth_date'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'phone' => $phone,
                    'medical_record_no' => 'RM-LSS-' . strtoupper(Str::random(6)),
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('patient.home')->with('success', 'Akun berhasil dibuat. Selamat datang di Lumina!');
    }
}
