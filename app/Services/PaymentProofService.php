<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\PaymentProofRefused;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentProofUploaded;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A member's proof of transfer (H10, business rule 14). The file goes to the PRIVATE disk
 * ("local", storage/app/private, never served publicly) under a random name; it is opened only
 * through controllers that check the admin or the owner. Saving sets the payment to
 * pending_verification (only the admin can then mark it paid). A replaced proof (after a
 * rejection) is deleted only once the new one is saved. File names are never logged.
 */
class PaymentProofService
{
    private const FOLDER = 'payment-proofs';

    public function __construct(private readonly MemberNotifier $notifier) {}

    public function upload(Payment $payment, UploadedFile $file): Payment
    {
        $disk = Storage::disk('local');
        $newPath = $file->store(self::FOLDER, 'local');
        $oldPath = null;

        try {
            $payment = DB::transaction(function () use ($payment, $newPath, &$oldPath) {
                $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                if (! in_array($locked->status, [PaymentStatus::Unpaid, PaymentStatus::PayLater], true)) {
                    throw new PaymentProofRefused(__('This payment cannot receive another proof.'));
                }

                $oldPath = $locked->proof_path;
                $locked->fill(['proof_path' => $newPath, 'proof_uploaded_at' => now(), 'method' => 'bank_transfer', 'admin_note' => null]);
                $locked->status = PaymentStatus::PendingVerification;
                $locked->save();

                return $locked;
            });
        } catch (Throwable $failed) {
            $disk->delete($newPath); // nothing was saved, so the new file must not stay behind

            throw $failed;
        }

        if ($oldPath !== null && $oldPath !== $newPath) {
            $disk->delete($oldPath);
        }

        $this->tellAdmin($payment);

        return $payment;
    }

    private function tellAdmin(Payment $payment): void
    {
        $payment->load(['enrolment.swimmer', 'enrolment.package']);
        $admin = User::where('role', Role::Admin)->first();

        if ($admin !== null) {
            $this->notifier->send($admin, new PaymentProofUploaded($payment)); // in the app, and on Telegram when linked
        }
    }
}
