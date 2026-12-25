<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAgreementsAreSignedMiddleware;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SignAgreementsController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Member/Agreements', [
            'user' => $request->user(),
            'agreements' => $request->user()->agreementStatuses(),
        ]);
    }

    public function store(string $agreement)
    {
        $column = match ($agreement) {
            'membership' => 'membership_agreement_signed_at',
            'anti-doping' => 'anti_doping_agreement_signed_at',
            default => abort(404),
        };

        auth()->user()->update([$column => now()]);

        // From the agreements' own page the user goes on to Insidan, which leads back if there is more to sign.
        return url()->previousPath() === '/profile' ? back() : redirect('/insidan');
    }

    /**
     * Let the user continue without signing agreements that are about to expire.
     */
    public function postpone(Request $request)
    {
        abort_if($request->user()->mustSignAgreements(), 403);

        $request->session()->put(EnsureAgreementsAreSignedMiddleware::POSTPONED_SESSION_KEY, true);

        return redirect()->intended('/insidan');
    }
}
