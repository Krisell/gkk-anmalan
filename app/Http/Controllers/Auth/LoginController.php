<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Login;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        return Inertia::render('Auth/Login');
    }

    /** Called when the password was right. A full page load, so that nothing is left from before the visitor signed in. */
    protected function authenticated(Request $request, User $user)
    {
        $user->logins()->create(['method' => Login::PASSWORD]);

        return Inertia::location(redirect()->intended($this->redirectPath()));
    }

    /**
     * Only on this device, so that signing out on a computer doesn't also sign the member out of the app. A full page
     * load, so that nothing is left in the browser's memory or history from the one who signed out.
     */
    public function logout(Request $request)
    {
        Auth::logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return Inertia::location('/insidan');
    }
}
