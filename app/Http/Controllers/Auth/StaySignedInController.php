<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Called each time the app on the phone's home screen is started, so that a member never has to sign in again. When the
 * app is installed, it may start with the browser's session, which would otherwise end after a while. A browser keeps a
 * cookie for 400 days at most, so it also has to be renewed.
 */
class StaySignedInController extends Controller
{
    public function __invoke()
    {
        // The admin would stay signed in as someone else.
        abort_if(session()->has('original_impersonating_user'), 403);

        Auth::guard('web')->staySignedIn();

        return response()->noContent();
    }
}
