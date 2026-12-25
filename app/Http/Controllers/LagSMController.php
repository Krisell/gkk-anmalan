<?php

namespace App\Http\Controllers;

use App\Support\PageHead;
use Inertia\Inertia;

class LagSMController extends Controller
{
    public function index()
    {
        return Inertia::render('Site/LagSm', [
            // The page is also served at /lagsm.
            'head' => PageHead::make(
                'Lag-SM 2024',
                'Göteborg Kraftsportklubb tog medalj i alla fyra tävlingsklasser i Lag-SM 2024: herrar och damer i klassisk styrkelyft och klassisk bänkpress.',
                url('/lag-sm'),
            ),
        ]);
    }
}
