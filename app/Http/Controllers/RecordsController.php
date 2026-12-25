<?php

namespace App\Http\Controllers;

use App\Models\Result;
use App\Support\PageHead;
use Inertia\Inertia;

class RecordsController extends Controller
{
    public function index()
    {
        return Inertia::render('Site/Records', [
            'results' => Result::with('user:id,first_name,last_name')->get(),
            'head' => PageHead::make(
                'Klubbrekord',
                'Klubbrekorden i Göteborg Kraftsportklubb: det bästa resultatet i varje viktklass och gren, för kvinnor och män.',
            ),
        ]);
    }
}
