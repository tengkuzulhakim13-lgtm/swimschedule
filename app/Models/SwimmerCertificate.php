<?php

namespace App\Models;

use Database\Factories\SwimmerCertificateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Certificate for a passed final test, one per enrolment. Names are copies made when it
 * is issued, so later renames do not change it. The number shown (SS-C-000001) is not stored.
 */
class SwimmerCertificate extends Model
{
    /** @use HasFactory<SwimmerCertificateFactory> */
    use HasFactory;

    protected $fillable = [
        'enrolment_id',
        'swimmer_id',
        'swimmer_name',
        'level_name',
        'package_name',
        'issued_on',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
        ];
    }

    /** The certificate number shown: "SS-C-" and the id padded to six digits (not stored). */
    public function number(): string
    {
        return 'SS-C-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function swimmer(): BelongsTo
    {
        return $this->belongsTo(Swimmer::class);
    }

    /** The instructor or admin who ticked Pass (issued_by). */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
