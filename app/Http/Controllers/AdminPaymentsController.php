<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminPaymentsController extends Controller
{
    public function index()
    {
        $query = Payment::with([
            'user:id,first_name,last_name,email',
            'competition:id,name,date',
        ]);

        // Only exclude paid payments if include_paid is not requested
        if (! request()->has('include_paid')) {
            $query->where(function ($q) {
                $q->whereNull('state')->orWhere('state', '!=', 'PAID');
            });
        }

        $payments = $query->get();

        // For the payments page's own request, when paid payments should be shown too.
        if (request()->has('include_paid') && request()->expectsJson()) {
            $payments = $payments->filter(function ($payment) {
                return $payment->user !== null;
            })->values();

            return response()->json(['payments' => $payments]);
        }

        return Inertia::render('Admin/Payments', [
            'initialPayments' => $payments,
            'user' => auth()->user(),
        ]);
    }
}
