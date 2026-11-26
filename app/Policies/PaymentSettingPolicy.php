<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\PaymentSetting;
use App\Models\User;

/**
 * The club's bank transfer details (Admin10): only the admin opens and saves them. The QR image
 * is shown to every signed-in user (members see it when they pay, Phase H).
 */
class PaymentSettingPolicy
{
    public function update(User $actor, ?PaymentSetting $setting = null): bool
    {
        return $actor->role === Role::Admin;
    }

    public function viewQr(User $actor, ?PaymentSetting $setting = null): bool
    {
        return true;
    }
}
