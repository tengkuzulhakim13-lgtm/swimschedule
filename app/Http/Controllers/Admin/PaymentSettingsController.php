<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentSettingsRequest;
use App\Models\PaymentSetting;
use App\Services\PaymentSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Payment details (Admin10): the bank details form and a preview of what members see when they pay. */
class PaymentSettingsController extends Controller
{
    public function __construct(private readonly PaymentSettingsService $settings) {}

    public function edit(): View
    {
        Gate::authorize('update', PaymentSetting::class);

        return view('admin.payment-settings.edit', ['setting' => $this->settings->current()]);
    }

    public function update(PaymentSettingsRequest $request): RedirectResponse
    {
        $this->settings->save($request->safe()->except('qr_image'), $request->file('qr_image'));

        return redirect()->route('admin.payment-settings.edit')->with('status', __('The payment details were saved.'));
    }
}
