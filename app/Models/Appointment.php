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