<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ViewAsMemberMiddleware;

class ViewAsMemberController extends Controller
{
    public function store()
    {
        session([ViewAsMemberMiddleware::SESSION_KEY => true]);
    }

    public function delete()
    {
        session()->forget(ViewAsMemberMiddleware::SESSION_KEY);
    }
}
