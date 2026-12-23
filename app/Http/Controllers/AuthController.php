<?php

namespace App\Http\Controllers;

use App\Models\Login;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Signing in with Google, in the same window: the app on an iPhone's home screen can't get an answer from a new one.
 * https://developers.google.com/identity/openid-connect/openid-connect
 */
class AuthController extends Controller
{
    private const GOOGLE_CLIENT_ID = '52915573324-bn4g8a0iuv4r9mbgmi23sd8464g0j0mv.apps.googleusercontent.com';

    public function redirectToGoogle(Request $request)
    {
        $nonce = Str::random(40);

        $request->session()->put('google_sign_in', [
            'nonce' => $nonce,
            'remember' => $request->boolean('remember'),
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.\http_build_query([
            'client_id' => self::GOOGLE_CLIENT_ID,
            // Has to be one of the addresses that are allowed for the client at Google (see docs/hosting.md).
            'redirect_uri' => route('google.callback'),
            'response_type' => 'id_token',
            'scope' => 'openid email',
            'nonce' => $nonce,
            'prompt' => 'select_account',
            'hl' => 'sv',
        ]));
    }

    /** Google's answer, sent here by the callback page. */
    public function google(Request $request)
    {
        $signIn = $request->session()->pull('google_sign_in');

        // The visitor went back without choosing an account.
        if (! $request->filled('idToken')) {
            return redirect()->route('login');
        }

        $keys = Http::get('https://www.googleapis.com/oauth2/v3/certs')->json();
        $payload = (array) JWT::decode(
            $request->input('idToken'),
            JWK::parseKeySet($keys),
        );

        abort_if($payload['aud'] !== self::GOOGLE_CLIENT_ID, 401);

        // Not an answer to a sign-in that was started here, or the session has expired since.
        if (! $signIn || ! \hash_equals($signIn['nonce'], $payload['nonce'] ?? '')) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Det gick inte att logga in med Google. Försök igen, eller logga in med lösenord.']);
        }

        if (($payload['email_verified'] ?? false) !== true) {
            return redirect()->route('login')->withErrors(['email' => trans('auth.failed')]);
        }

        return $this->login($payload['email'], $signIn['remember']);
    }

    private function login($email, bool $remember)
    {
        // Emails are stored lowercase.
        $email = Str::lower(\trim((string) $email));

        $user = User::whereEmail($email)->first();

        if ($user) {
            auth()->login($user, $remember);
            $user->logins()->create(['method' => Login::GOOGLE]);

            return redirect()->intended('/insidan');
        }

        return redirect()->route('register', ['email' => $email]);
    }
}
