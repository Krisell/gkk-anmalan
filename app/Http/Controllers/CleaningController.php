<?php

namespace App\Http\Controllers;

use App\Models\CleaningPeriod;

class CleaningController extends Controller
{
    public function index()
    {
        return view('cleaning', [
            'periods' => CleaningPeriod::active()->notEnded()->with('cleaners')->orderBy('starts_on')->get()->map->summary(),
            'user' => auth()->user(),
        ]);
    }
}
