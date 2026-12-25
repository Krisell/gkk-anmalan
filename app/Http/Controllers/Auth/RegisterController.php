<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\GrantAccountMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = AppServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:register')->only('register');
    }

    public function showRegistrationForm()
    {
        // Google sign-in sends addresses without an account here. Anything in the link that isn't an address is ignored.
        return Inertia::render('Auth/Register', [
            'prefill' => (object) (\json_decode(\base64_decode((string) request('data'))) ?? []),
            'emailWithoutAccount' => \filter_var(request('email'), FILTER_VALIDATE_EMAIL) ?: null,
        ]);
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'birth_year' => ['required', 'integer', 'min:1900', 'max:2050'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'first_name.*' => 'Skriv ett förnamn, högst 255 tecken.',
            'last_name.*' => 'Skriv ett efternamn, högst 255 tecken.',
            'birth_year.*' => 'Skriv ditt födelseår med 4 siffror.',
            'email.unique' => 'Epostadressen används redan av ett konto. Logga in, eller återställ lösenordet om du har glömt det.',
            'email.*' => 'Skriv en giltig epostadress.',
            'password.confirmed' => 'Lösenorden är inte lika.',
            'password.*' => 'Lösenordet måste vara minst 6 tecken.',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'birth_year' => $data['birth_year'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        Mail::to($user)->send(new WelcomeMail);
        Mail::to('martin.krisell@gmail.com')->send(new GrantAccountMail);

        return $user;
    }

    /** A full page load, so that the page gets the new session's CSRF token. */
    protected function registered(Request $request, User $user)
    {
        return Inertia::location($this->redirectPath());
    }
}
