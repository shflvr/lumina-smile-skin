<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    protected $fillable = [
        'booking_code',
        'patient_id',
        'doctor_id',
        'treatment_id',
        'appointment_date',
        'slot_start_time',
        'slot_end_time',
        'queue_number',
        'room_label',
        'chief_complaint',
        'status',
        'locked_until',
        'checked_in_by',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'locked_until' => 'datetime',
    ];

    /** Alfabet tanpa karakter yang mudah tertukar (0/O, 1/I/L) agar kode mudah dibaca & diketik. */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Kode booking: LSS-YYYYMMDD-XXXXXXXX (8 karakter acak dari 31 huruf/angka = ~8,5 triliun kombinasi
     * per tanggal), dibuat dengan random_int (CSPRNG) dan dijamin unik.
     * Kode ini menjadi "kunci" halaman antrean publik & klaim akun, jadi tidak boleh bisa ditebak.
     */
    public static function generateBookingCode(string $appointmentDate): string
    {
        $prefix = 'LSS-' . str_replace('-', '', $appointmentDate) . '-';
        $max = strlen(self::CODE_ALPHABET) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= self::CODE_ALPHABET[random_int(0, $max)];
            }
            $code = $prefix . $suffix;
        } while (static::where('booking_code', $code)->exists());

        return $code;
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AppointmentLog::class);
    }

    public function consultationNote(): HasOne
    {
        return $this->hasOne(ConsultationNote::class);
    }
}