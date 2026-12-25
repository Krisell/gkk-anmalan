<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/insidan';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return Inertia::render('Auth/Login', ['to' => session('url.intended', '')]);
    }

    /** A full page load, so that the page gets the new session's CSRF token. */
    protected function authenticated(Request $request, User $user)
    {
        return Inertia::location(redirect()->intended($this->redirectPath()));
    }

    /** A full page load, so that nothing is left in the browser's memory or history from the one who logged out. */
    protected function loggedOut(Request $request)
    {
        Inertia::clearHistory();

        return Inertia::location('/insidan');
    }
}
