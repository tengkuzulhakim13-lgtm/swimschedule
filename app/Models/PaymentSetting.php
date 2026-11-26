<?php

namespace App\Models;

use Database\Factories\PaymentSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** The club's bank transfer details and QR image: one row, edited only by the admin. */
class PaymentSetting extends Model
{
    /** @use HasFactory<PaymentSettingFactory> */
    use HasFactory;

    protected $fillable = ['account_name', 'bank_name', 'account_number', 'qr_image_path', 'instructions'];
}
