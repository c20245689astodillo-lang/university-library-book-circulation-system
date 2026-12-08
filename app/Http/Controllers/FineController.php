<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateFinePaymentStatusRequest;
use App\Models\Fine;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;

class FineController extends Controller
{
    public function updatePaymentStatus(UpdateFinePaymentStatusRequest $request, Fine $fine, LoanService $loans): RedirectResponse
    {
        $paymentStatus = $request->validated('payment_status');
        $loans->updateFinePaymentStatus($fine, $paymentStatus);

        return redirect()->route('dashboard')->with('success', 'Fine marked as '.$paymentStatus.'.');
    }
}
