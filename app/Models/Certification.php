<?php

namespace App\Models;

use App\Enums\CertificationStatus;
use Database\Factories\CertificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An instructor's certificate (for example lifeguard or coaching) with its expiry date. */
class Certification extends Model
{
    /** @use HasFactory<CertificationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'issued_date', 'expiry_date'];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function status(): CertificationStatus
    {
        return CertificationStatus::forExpiry($this->expiry_date);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}
