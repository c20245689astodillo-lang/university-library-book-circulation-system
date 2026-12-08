<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateFineRequest;
use App\Models\Fine;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;

class FineController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | FINE PAYMENT ACTIONS
    |--------------------------------------------------------------------------
    */

    public function updatePaymentStatus(UpdateFineRequest $request, Fine $fine, LoanService $loans): RedirectResponse
    {
        $paymentStatus = $request->validated('payment_status');
        $loans->updateFinePaymentStatus($fine, $paymentStatus);

        return redirect()->route('dashboard')->with('success', 'Fine marked as '.$paymentStatus.'.');
    }
}
