<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentIndexRequest;
use App\Services\Admin\PaymentOverview;
use Illuminate\Contracts\View\View;

/** Payments (Figma A6): four numbers and the payment records with search and status chips. */
class PaymentController extends Controller
{
    public function index(PaymentIndexRequest $request, PaymentOverview $overview): View
    {
        return view('admin.payments.index', [
            'stats' => $overview->stats(),
            'payments' => $overview->search($request->validated()),
            'status' => $request->validated('status'),
            'search' => $request->validated('search'),
        ]);
    }
}
