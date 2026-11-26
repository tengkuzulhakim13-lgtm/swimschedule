<?php

namespace App\Services;

use App\Models\PaymentSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The one-row payment_settings table (F17): the bank details and QR image every Pay now page
 * shows. Saving updates that row in place (it is created only if it is missing) and never adds
 * a second one. The QR is kept on the private disk under a random name and shown only through
 * the signed-in QR route; a new QR replaces the old file. The details are never logged.
 */
class PaymentSettingsService
{
    private const QR_FOLDER = 'payment-qr';

    /** The saved row, or an empty unsaved one before the first save. */
    public function current(): PaymentSetting
    {
        return PaymentSetting::query()->orderBy('id')->first() ?? new PaymentSetting;
    }

    /** @param  array{account_name: string, bank_name: string, account_number: string, instructions?: ?string}  $data */
    public function save(array $data, ?UploadedFile $qr): PaymentSetting
    {
        $newQr = $qr?->store(self::QR_FOLDER, 'local');
        $oldQr = null;

        try {
            $setting = DB::transaction(function () use ($data, $newQr, &$oldQr) {
                $setting = PaymentSetting::query()->orderBy('id')->lockForUpdate()->first() ?? new PaymentSetting;
                $setting->fill(Arr::only($data, ['account_name', 'bank_name', 'account_number', 'instructions']));

                if ($newQr !== null) {
                    $oldQr = $setting->qr_image_path;
                    $setting->qr_image_path = $newQr;
                }

                $setting->save();

                return $setting;
            });
        } catch (Throwable $failed) {
            if ($newQr !== null) {
                Storage::disk('local')->delete($newQr); // the row was not saved, so drop the new file
            }

            throw $failed;
        }

        if ($oldQr !== null && $oldQr !== $newQr) {
            Storage::disk('local')->delete($oldQr);
        }

        return $setting;
    }

    /** Streams the QR image from the private disk, or null when there is none. */
    public function qrResponse(): ?StreamedResponse
    {
        $path = $this->current()->qr_image_path;
        $disk = Storage::disk('local');

        if ($path === null || ! $disk->exists($path)) {
            return null;
        }

        return $disk->response($path, 'payment-qr.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
