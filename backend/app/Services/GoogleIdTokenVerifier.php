<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies a Google Identity Services ID token (the `credential` the
 * "Sign in with Google" button hands the browser) using Google's own
 * tokeninfo endpoint — Google checks the signature and expiry, this class
 * checks the claims that make the token *ours*: audience = our client ID,
 * a Google issuer, not expired, and a verified email.
 *
 * tokeninfo (rather than verifying the JWT locally against Google's JWKS)
 * keeps this dependency-free; the cost is one HTTPS round-trip per sign-in,
 * which is negligible at sign-in frequency.
 */
class GoogleIdTokenVerifier
{
    public const TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';

    protected const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /**
     * The verified identity, or null when the token is invalid, expired,
     * issued for another app, or Google can't be reached.
     *
     * @return array{sub: string, email: string, name: ?string}|null
     */
    public function verify(string $idToken, string $clientId): ?array
    {
        try {
            $response = Http::timeout(5)->acceptJson()->get(self::TOKENINFO_URL, ['id_token' => $idToken]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if (! $response->ok()) {
            return null;
        }

        $claims = $response->json();

        $valid = is_array($claims)
            && ($claims['aud'] ?? null) === $clientId
            && in_array($claims['iss'] ?? null, self::ISSUERS, true)
            && (int) ($claims['exp'] ?? 0) > time()
            && filled($claims['sub'] ?? null)
            && filled($claims['email'] ?? null)
            // tokeninfo returns booleans as strings ("true").
            && in_array($claims['email_verified'] ?? null, [true, 'true'], true);

        if (! $valid) {
            return null;
        }

        return [
            'sub' => (string) $claims['sub'],
            'email' => strtolower((string) $claims['email']),
            'name' => filled($claims['name'] ?? null) ? (string) $claims['name'] : null,
        ];
    }
}
