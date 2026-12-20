<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'doctor_id',
        'exception_date',
        'type',
        'start_time',
        'end_time',
        'reason',
    ];

    protected $casts = [
        'exception_date' => 'date',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}