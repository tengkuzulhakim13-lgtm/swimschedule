<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The one payment for an enrolment (amount in ringgit). Status and paid_at are set
 * only by the payment service; a payment becomes paid only when the admin marks it.
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = ['enrolment_id', 'amount', 'method', 'proof_path', 'proof_uploaded_at', 'admin_note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
        ];
    }

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    /** The reference shown to members and the admin: "SS-" and the id padded to six digits (not stored). */
    public function reference(): string
    {
        return 'SS-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /** The payment id in a reference such as "SS-000123", "ss000123" or "123"; null if it is not one. */
    public static function idFromReference(string $text): ?int
    {
        return preg_match('/^\s*(?:ss-?)?0*(\d{1,9})\s*$/i', $text, $match) ? (int) $match[1] : null;
    }
}
