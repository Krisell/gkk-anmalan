<?php

namespace App\Http\Controllers;

use App\Models\DocumentFolder;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function index()
    {
        $query = DocumentFolder::query();

        if (! collect(['admin', 'superadmin'])->contains(auth()->user()->role)) {
            $query->whereOnlyAdministrators(0);
        }

        return Inertia::render('Member/Documents', [
            'folders' => $query->with('documents')->get(),
            'user' => auth()->user(),
        ]);
    }
}
