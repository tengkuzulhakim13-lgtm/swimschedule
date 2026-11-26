<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use App\Services\PaymentSettingsService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** GET /payment-qr: the club's payment QR image for any signed-in, active user (members pay with it). */
class PaymentQrController extends Controller
{
    public function __invoke(PaymentSettingsService $settings): StreamedResponse
    {
        Gate::authorize('viewQr', PaymentSetting::class);

        return $settings->qrResponse() ?? abort(404);
    }
}
