<?php

namespace App\Services;

use App\Exceptions\FortnoxTokenException;
use App\Models\IntegrationToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class Fortnox
{
    /**
     * Why a request to Fortnox failed, in words that can be shown to an admin.
     */
    public static function errorMessage(Response|RequestException|ConnectionException $failure): string
    {
        if ($failure instanceof ConnectionException) {
            return 'Fortnox svarade inte';
        }

        $response = $failure instanceof RequestException ? $failure->response : $failure;

        // Fortnox's documentation has the key both with and without a capital letter
        return $response->json('ErrorInformation.message')
            ?? $response->json('ErrorInformation.Message')
            ?? "HTTP {$response->status()}";
    }

    private function refresh()
    {
        $baseURL = 'https://apps.fortnox.se/oauth-v1';
        $config = config('services.fortnox');

        $integrationToken = IntegrationToken::whereType('fortnox')->first();

        try {
            $response = Http::asForm()->withBasicAuth($config['client_id'], $config['client_secret'])->post($baseURL.'/token', [
                'refresh_token' => $integrationToken->refresh_token,
                'grant_type' => 'refresh_token',
            ]);
        } catch (ConnectionException) {
            throw new FortnoxTokenException('Could not renew the Fortnox access token: no answer from Fortnox.');
        }

        $token = $response->json();

        if ($response->failed() || ! isset($token['access_token'], $token['refresh_token'], $token['expires_in'])) {
            // An OAuth error code, for example invalid_grant when the refresh token has expired or is already used
            $error = \is_string($token['error'] ?? null) ? $token['error'] : 'no error code';

            throw new FortnoxTokenException("Could not renew the Fortnox access token: HTTP {$response->status()}, {$error}.");
        }

        $integrationToken->update([
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'],
            'access_token_expires_at' => now()->addSeconds($token['expires_in']),
        ]);

        return $integrationToken;
    }

    public function token()
    {
        $integrationToken = IntegrationToken::whereType('fortnox')->first();

        if (! $integrationToken) {
            return null;
        }

        if ($integrationToken->access_token_expires_at->subMinutes(5)->isFuture()) {
            return $integrationToken->access_token;
        }

        return $this->refresh()->access_token;
    }
}
