<?php

namespace App\Support;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;

class GoogleAccessToken
{
    /**
     * An OAuth access token for a service account, which works for an hour.
     * https://developers.google.com/identity/protocols/oauth2/service-account#httprest
     *
     * @param  string  $scopes  Separated by spaces
     */
    public static function for(string $email, string $privateKey, string $scopes): string
    {
        $assertion = JWT::encode([
            'iss' => $email,
            'scope' => $scopes,
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => \time(),
            'exp' => \time() + 60 * 60,
        ], $privateKey, 'RS256');

        return Http::asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])
            ->throw()
            ->json('access_token');
    }
}
