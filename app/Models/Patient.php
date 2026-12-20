<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'birth_date',
        'gender',
        'phone',
        'medical_record_no',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Samakan format nomor telepon: "+62 812-3456" / "62812..." / "812..." -> "0812...".
     * Dipakai agar satu orang tidak tercatat sebagai beberapa pasien hanya karena beda format nomor.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif ($digits !== '' && $digits[0] === '8') {
            $digits = '0' . $digits;
        }

        return $digits;
    }
}
