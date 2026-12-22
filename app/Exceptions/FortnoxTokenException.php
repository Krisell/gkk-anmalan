<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when Fortnox doesn't give us a new access token. Only says why, without the request or Fortnox's answer.
 */
class FortnoxTokenException extends RuntimeException
{
    /**
     * Shown by the payment tools page. Other requests get the ordinary error page.
     */
    public function render(Request $request): ?JsonResponse
    {
        if (! $request->expectsJson()) {
            return null;
        }

        return response()->json([
            'error' => 'Anslutningen till Fortnox kunde inte förnyas. Försök igen om en stund. Om det inte hjälper behöver Fortnox-integrationen kopplas från och aktiveras på nytt.',
        ], 422);
    }
}
