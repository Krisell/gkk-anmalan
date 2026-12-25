<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ViewAsMemberMiddleware;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ViewAsMemberController extends Controller
{
    public function store()
    {
        session([ViewAsMemberMiddleware::SESSION_KEY => true]);
        // The pages in the browser's history look as they do for an admin.
        Inertia::clearHistory();

        $previous = url()->previousPath();

        // Members can't open the admin pages.
        return redirect(Str::startsWith($previous, '/admin/') ? '/insidan' : url()->previous('/insidan'));
    }

    public function delete()
    {
        session()->forget(ViewAsMemberMiddleware::SESSION_KEY);
        Inertia::clearHistory();

        return back(fallback: '/insidan');
    }
}
