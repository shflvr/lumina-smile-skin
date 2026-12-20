<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Treatment extends Model
{
    protected $fillable = [
        'specialization_id',
        'name',
        'duration_minutes',
        'base_price',
        'requires_dp',
        'is_active',
    ];
    protected $casts = [
    'duration_minutes' => 'integer',
    'base_price' => 'decimal:2',
    'requires_dp' => 'boolean',
    'is_active' => 'boolean',
    ];

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }
}