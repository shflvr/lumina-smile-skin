<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'patient_id',
        'action',
        'scope',
        'granted',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'granted' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
